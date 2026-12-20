<?php

namespace App\Smpp;

/**
 * SMPP 3.4 PDUs: just the commands an IPRN gateway needs (bind, submit/deliver,
 * enquire_link, unbind, generic_nack). Bodies are kept as named fields.
 */
final class Pdu
{
    public const BIND_RECEIVER = 0x00000001;
    public const BIND_TRANSMITTER = 0x00000002;
    public const SUBMIT_SM = 0x00000004;
    public const DELIVER_SM = 0x00000005;
    public const UNBIND = 0x00000006;
    public const BIND_TRANSCEIVER = 0x00000009;
    public const ENQUIRE_LINK = 0x00000015;
    public const GENERIC_NACK = 0x80000000;
    public const RESP = 0x80000000;

    public const ESME_ROK = 0x00;
    public const ESME_RINVCMDID = 0x03;
    public const ESME_RINVBNDSTS = 0x04;
    public const ESME_RBINDFAIL = 0x0D;
    public const ESME_RINVPASWD = 0x0E;
    public const ESME_RINVSYSID = 0x0F;
    public const ESME_RSYSERR = 0x08;
    public const ESME_RTHROTTLED = 0x58;
    public const ESME_RX_P_APPN = 0x64;

    private const TLV_MESSAGE_PAYLOAD = 0x0424;

    public const BINDS = [self::BIND_RECEIVER => 'receiver', self::BIND_TRANSMITTER => 'transmitter', self::BIND_TRANSCEIVER => 'transceiver'];

    /** @param array<string, mixed> $body */
    public function __construct(
        public int $command,
        public int $status = 0,
        public int $sequence = 0,
        public array $body = [],
    ) {
    }

    public function isResponse(): bool
    {
        return ($this->command & self::RESP) !== 0;
    }

    public function respond(int $status = self::ESME_ROK, array $body = []): self
    {
        return new self($this->command | self::RESP, $status, $this->sequence, $body);
    }

    /** Pull one whole PDU off the front of $buffer, or null if it is not all there yet. */
    public static function shift(string &$buffer): ?self
    {
        if (strlen($buffer) < 16) {
            return null;
        }

        $length = unpack('N', $buffer)[1];
        if ($length < 16 || $length > 65536) {
            throw new \UnexpectedValueException("bad PDU length {$length}");
        }
        if (strlen($buffer) < $length) {
            return null;
        }

        $raw = substr($buffer, 0, $length);
        $buffer = (string) substr($buffer, $length);

        return self::decode($raw);
    }

    public static function decode(string $raw): self
    {
        ['c' => $command, 's' => $status, 'q' => $sequence] = unpack('Nlen/Nc/Ns/Nq', $raw);
        $pdu = new self($command, $status, $sequence);
        $r = new Reader(substr($raw, 16));

        // A failed response usually carries no body.
        if ($pdu->isResponse() && $status !== self::ESME_ROK) {
            return $pdu;
        }

        $pdu->body = match ($command) {
            self::BIND_RECEIVER, self::BIND_TRANSMITTER, self::BIND_TRANSCEIVER => [
                'system_id' => $r->cstr(), 'password' => $r->cstr(), 'system_type' => $r->cstr(),
                'interface_version' => $r->byte(), 'addr_ton' => $r->byte(), 'addr_npi' => $r->byte(),
                'address_range' => $r->cstr(),
            ],
            self::BIND_RECEIVER | self::RESP, self::BIND_TRANSMITTER | self::RESP, self::BIND_TRANSCEIVER | self::RESP,
            self::SUBMIT_SM | self::RESP, self::DELIVER_SM | self::RESP => $r->done() ? [] : ['id' => $r->cstr()],
            self::SUBMIT_SM, self::DELIVER_SM => self::decodeSm($r),
            default => [],
        };

        return $pdu;
    }

    public function encode(): string
    {
        $b = $this->body;

        $body = match ($this->command) {
            self::BIND_RECEIVER, self::BIND_TRANSMITTER, self::BIND_TRANSCEIVER =>
                self::c($b['system_id'] ?? '') . self::c($b['password'] ?? '') . self::c($b['system_type'] ?? '')
                . chr(0x34) . chr($b['addr_ton'] ?? 0) . chr($b['addr_npi'] ?? 0) . self::c(''),
            self::BIND_RECEIVER | self::RESP, self::BIND_TRANSMITTER | self::RESP, self::BIND_TRANSCEIVER | self::RESP,
            self::SUBMIT_SM | self::RESP, self::DELIVER_SM | self::RESP =>
                $this->status === self::ESME_ROK ? self::c($b['id'] ?? '') : '',
            self::SUBMIT_SM, self::DELIVER_SM => self::encodeSm($b),
            default => '',
        };

        return pack('NNNN', 16 + strlen($body), $this->command, $this->status, $this->sequence) . $body;
    }

    /** @return array<string, mixed> */
    private static function decodeSm(Reader $r): array
    {
        $sm = [
            'service_type' => $r->cstr(),
            'source_ton' => $r->byte(), 'source_npi' => $r->byte(), 'source' => $r->cstr(),
            'dest_ton' => $r->byte(), 'dest_npi' => $r->byte(), 'destination' => $r->cstr(),
            'esm_class' => $r->byte(), 'protocol_id' => $r->byte(), 'priority' => $r->byte(),
            'schedule' => $r->cstr(), 'validity' => $r->cstr(),
            'registered_delivery' => $r->byte(), 'replace' => $r->byte(),
            'data_coding' => $r->byte(), 'default_msg_id' => $r->byte(),
        ];
        $bytes = $r->bytes($r->byte());

        while (! $r->done()) {
            ['t' => $tag, 'l' => $len] = $r->unpack('nt/nl', 4);
            $value = $r->bytes($len);
            if ($tag === self::TLV_MESSAGE_PAYLOAD && $bytes === '') {
                $bytes = $value;
            }
        }

        // UDHI set: the first octet says how long the user data header is.
        if (($sm['esm_class'] & 0x40) && $bytes !== '') {
            $bytes = substr($bytes, ord($bytes[0]) + 1);
        }

        $sm['text'] = Text::decode($bytes, $sm['data_coding']);
        $sm['receipt'] = ($sm['esm_class'] & 0x3C) === 0x04;

        return $sm;
    }

    /** @param array<string, mixed> $b */
    private static function encodeSm(array $b): string
    {
        [$coding, $bytes] = Text::encode((string) ($b['text'] ?? ''));
        // Over one octet of length the text rides in message_payload instead.
        $inline = strlen($bytes) <= 254;

        return self::c($b['service_type'] ?? '')
            . chr($b['source_ton'] ?? 5) . chr($b['source_npi'] ?? 0) . self::c((string) ($b['source'] ?? ''))
            . chr($b['dest_ton'] ?? 1) . chr($b['dest_npi'] ?? 1) . self::c((string) ($b['destination'] ?? ''))
            . chr(0) . chr(0) . chr(0) . self::c('') . self::c('')
            . chr($b['registered_delivery'] ?? 0) . chr(0) . chr($coding) . chr(0)
            . ($inline
                ? chr(strlen($bytes)) . $bytes
                : chr(0) . pack('nn', self::TLV_MESSAGE_PAYLOAD, strlen($bytes)) . $bytes);
    }

    private static function c(string $s): string
    {
        return $s . "\0";
    }
}
