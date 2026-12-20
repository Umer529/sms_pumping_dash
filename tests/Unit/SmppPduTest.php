<?php

namespace Tests\Unit;

use App\Smpp\Pdu;
use PHPUnit\Framework\TestCase;

class SmppPduTest extends TestCase
{
    private function roundTrip(Pdu $pdu): Pdu
    {
        $buffer = $pdu->encode() . 'tail';
        $out = Pdu::shift($buffer);
        $this->assertSame('tail', $buffer, 'shift must consume exactly one PDU');

        return $out;
    }

    public function test_bind_round_trip(): void
    {
        $p = $this->roundTrip(new Pdu(Pdu::BIND_TRANSMITTER, 0, 7, ['system_id' => 'carrier', 'password' => 'pw']));

        $this->assertSame([Pdu::BIND_TRANSMITTER, 7, 'carrier', 'pw'], [$p->command, $p->sequence, $p->body['system_id'], $p->body['password']]);
    }

    public function test_sms_text_survives_in_ascii_ucs2_and_payload(): void
    {
        foreach (['Your code is 1234', 'کوڈ 1234 — код', str_repeat('A long OTP message. ', 20)] as $text) {
            $p = $this->roundTrip(new Pdu(Pdu::SUBMIT_SM, 0, 1, ['source' => 'WhatsApp', 'destination' => '447400000123', 'text' => $text]));

            $this->assertSame($text, $p->body['text']);
            $this->assertSame(['WhatsApp', '447400000123'], [$p->body['source'], $p->body['destination']]);
        }
    }

    public function test_user_data_header_is_stripped(): void
    {
        $sm = "part one";
        $ud = "\x05\x00\x03\x2A\x02\x01" . $sm;   // concatenation UDH, then the text
        $body = "\0" . "\x05\x00X\0" . "\x01\x01" . "1\0"      // service_type, source, destination
            . "\x40\x00\x00" . "\0\0" . "\x00\x00\x00\x00"       // esm_class=UDHI, pid, priority, times, reg, replace, coding, default id
            . chr(strlen($ud)) . $ud;
        $raw = pack('NNNN', 16 + strlen($body), Pdu::DELIVER_SM, 0, 3) . $body;

        $this->assertSame('part one', Pdu::decode($raw)->body['text']);
    }

    public function test_partial_buffer_waits_and_garbage_length_throws(): void
    {
        $whole = (new Pdu(Pdu::ENQUIRE_LINK, 0, 9))->encode();
        $half = substr($whole, 0, 10);
        $this->assertNull(Pdu::shift($half));

        $this->expectException(\UnexpectedValueException::class);
        $bad = pack('NNNN', 3, 0, 0, 0);
        Pdu::shift($bad);
    }
}
