<?php

namespace App\Smpp;

/** One TCP link: a provider/customer that dialled us, or a bind we dialled out. */
final class Session
{
    public string $in = '';

    public string $out = '';

    public bool $bound = false;

    /** receiver | transmitter | transceiver, as bound. */
    public ?string $bindType = null;

    public bool $connecting = false;

    public bool $closing = false;

    public float $lastRx;

    public float $lastEnquire = 0;

    public float $openedAt;

    /** @var array<int, array{sms: ?int, test: bool}> sequence => what we sent, awaiting its resp */
    public array $inflight = [];

    private int $seq = 0;

    /** @param resource $stream */
    public function __construct(
        public $stream,
        public int $connectionId,
        public bool $dialled,
        public string $peer,
    ) {
        $this->lastRx = $this->openedAt = microtime(true);
    }

    public function send(Pdu $pdu): void
    {
        if ($pdu->sequence === 0) {
            $pdu->sequence = $this->nextSeq();
        }
        $this->out .= $pdu->encode();
    }

    public function nextSeq(): int
    {
        $this->seq = $this->seq >= 0x7FFFFFFF ? 1 : $this->seq + 1;

        return $this->seq;
    }

    /** Whether we may push SMS down this link (the peer's role, seen from our side). */
    public function canTransmit(): bool
    {
        if (! $this->bound) {
            return false;
        }

        // Dialled out: we bound, so we transmit unless we bound as receiver only.
        // Accepted: the peer bound, so we deliver to it unless it is transmit-only.
        return $this->dialled ? $this->bindType !== 'receiver' : $this->bindType !== 'transmitter';
    }
}
