<?php

namespace Tests\Feature;

use App\Models\Connection;
use App\Models\NumberRange;
use App\Models\SmsMessage;
use App\Models\User;
use App\Smpp\Engine;
use App\Smpp\Pdu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Drives the gateway in-process over real loopback sockets, playing the far end ourselves. */
class SmppDaemonTest extends TestCase
{
    use RefreshDatabase;

    private Engine $engine;

    /** @var resource[] */
    private array $sockets = [];

    protected function setUp(): void
    {
        parent::setUp();

        NumberRange::factory()->create(['prefix' => '4474', 'daily_limit' => 1000]);
        $this->engine = new Engine('127.0.0.1', 0);
    }

    protected function tearDown(): void
    {
        $this->engine->shutdown();
        foreach ($this->sockets as $s) {
            @fclose($s);
        }
        parent::tearDown();
    }

    private function freePort(): int
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($probe, false), ':'), 1);
        fclose($probe);

        return $port;
    }

    private function connection(array $attrs): Connection
    {
        return Connection::create($attrs + [
            'name' => 'Carrier', 'system_id' => 'carrier', 'password' => 'secret', 'bind_type' => 'transceiver',
            'headers' => ['enquire' => 30, 'tps' => 50, 'window' => 10], 'enabled' => true, 'state' => 'stopped',
        ]);
    }

    /** Tick the engine until $done returns something truthy, and return it. */
    private function until(callable $done, string $what)
    {
        for ($i = 0; $i < 100; $i++) {
            $this->engine->tick(0.02);
            if ($result = $done()) {
                return $result;
            }
        }
        $this->fail("timed out waiting for {$what}");
    }

    private function dial(int $port)
    {
        $s = $this->until(fn () => @stream_socket_client("tcp://127.0.0.1:{$port}", $e, $m, 1), 'the listener');
        stream_set_blocking($s, false);

        return $this->sockets[] = $s;
    }

    private function sendPdu($socket, Pdu $pdu): void
    {
        fwrite($socket, $pdu->encode());
    }

    private function readPdu($socket, string $what): Pdu
    {
        $buffer = '';

        return $this->until(function () use ($socket, &$buffer) {
            $buffer .= (string) fread($socket, 65536);

            return Pdu::shift($buffer);
        }, $what);
    }

    private function bind($socket, int $command, string $password = 'secret'): Pdu
    {
        $this->sendPdu($socket, new Pdu($command, 0, 1, ['system_id' => 'carrier', 'password' => $password]));

        return $this->readPdu($socket, 'bind_resp');
    }

    public function test_provider_binds_to_us_and_its_sms_are_ingested(): void
    {
        $port = $this->freePort();
        $c = $this->connection(['kind' => 'smpp_receive', 'mode' => 'server', 'port' => $port]);

        $refused = $this->bind($this->dial($port), Pdu::BIND_TRANSMITTER, 'wrong');
        $this->assertSame(Pdu::ESME_RINVPASWD, $refused->status);

        $provider = $this->dial($port);
        $this->assertSame(Pdu::ESME_ROK, $this->bind($provider, Pdu::BIND_TRANSMITTER)->status);
        $this->assertSame('bound', $c->fresh()->state);

        $this->sendPdu($provider, new Pdu(Pdu::SUBMIT_SM, 0, 2, ['source' => 'WhatsApp', 'destination' => '447400000123', 'text' => 'code 5555']));
        $resp = $this->readPdu($provider, 'submit_sm_resp');

        $sms = SmsMessage::sole();
        $this->assertSame([Pdu::SUBMIT_SM | Pdu::RESP, Pdu::ESME_ROK, (string) $sms->id], [$resp->command, $resp->status, $resp->body['id']]);
        $this->assertSame(['447400000123', 'WhatsApp', 'code 5555', 'smpp'], [$sms->msisdn, $sms->cli, $sms->message, $sms->source]);
        $this->assertSame(1, (int) $c->fresh()->in_count);

        $this->sendPdu($provider, new Pdu(Pdu::SUBMIT_SM, 0, 3, ['source' => 'X', 'destination' => '19990000000', 'text' => 'no range']));
        $this->assertSame(Pdu::ESME_RX_P_APPN, $this->readPdu($provider, 'reject')->status);

        $this->sendPdu($provider, new Pdu(Pdu::ENQUIRE_LINK, 0, 4));
        $this->assertSame(Pdu::ENQUIRE_LINK | Pdu::RESP, $this->readPdu($provider, 'enquire_link_resp')->command);
    }

    public function test_we_dial_the_provider_and_ingest_its_deliveries(): void
    {
        $smsc = stream_socket_server('tcp://127.0.0.1:0');
        $this->sockets[] = $smsc;
        $port = (int) substr(strrchr(stream_socket_get_name($smsc, false), ':'), 1);
        $c = $this->connection(['kind' => 'smpp_receive', 'mode' => 'client', 'host' => '127.0.0.1', 'port' => $port, 'bind_type' => 'receiver']);

        $link = $this->until(fn () => @stream_socket_accept($smsc, 0), 'our dial');
        stream_set_blocking($link, false);
        $this->sockets[] = $link;

        $bind = $this->readPdu($link, 'our bind');
        $this->assertSame([Pdu::BIND_RECEIVER, 'carrier', 'secret'], [$bind->command, $bind->body['system_id'], $bind->body['password']]);
        $this->sendPdu($link, $bind->respond(body: ['id' => 'SMSC']));
        $this->until(fn () => $c->fresh()->state === 'bound', 'bound state');

        $this->sendPdu($link, new Pdu(Pdu::DELIVER_SM, 0, 11, ['source' => 'Google', 'destination' => '447400000777', 'text' => 'G-123456']));
        $this->assertSame(Pdu::ESME_ROK, $this->readPdu($link, 'deliver_sm_resp')->status);
        $this->assertSame('G-123456', SmsMessage::sole()->message);
    }

    public function test_send_link_pushes_the_owners_new_sms_and_queued_tests(): void
    {
        $agent = User::factory()->agent()->create();
        $other = User::factory()->agent()->create();
        $port = $this->freePort();
        $c = $this->connection(['kind' => 'smpp_send', 'mode' => 'server', 'port' => $port, 'owner_id' => $agent->id]);

        $customer = $this->dial($port);
        $this->assertSame(Pdu::ESME_ROK, $this->bind($customer, Pdu::BIND_RECEIVER)->status);
        $this->engine->tick(0.02); // first pump fixes the cursor: history is not replayed

        foreach ([[$other, 'NOT-YOURS'], [$agent, 'YOURS']] as [$owner, $cli]) {
            SmsMessage::create(['msisdn' => '447400000555', 'cli' => $cli, 'message' => 'code 42', 'source' => 'http',
                'status' => 'delivered', 'agent_id' => $owner->id, 'received_at' => now()]);
        }

        $sm = $this->readPdu($customer, 'deliver_sm');
        $this->assertSame([Pdu::DELIVER_SM, 'YOURS', '447400000555', 'code 42'], [$sm->command, $sm->body['source'], $sm->body['destination'], $sm->body['text']]);
        $this->sendPdu($customer, $sm->respond(body: ['id' => '']));
        $this->until(fn () => (int) $c->fresh()->out_count === 1, 'out_count');

        Cache::put(Engine::TEST_KEY . $c->id, [['cli' => 'Test', 'destination' => '447400000001', 'message' => 'ping']]);
        $this->assertSame('ping', $this->readPdu($customer, 'test SMS')->body['text']);
    }

    public function test_stopping_a_connection_closes_its_port(): void
    {
        $port = $this->freePort();
        $c = $this->connection(['kind' => 'smpp_receive', 'mode' => 'server', 'port' => $port]);
        $this->dial($port);

        $c->update(['enabled' => false]);
        $this->engine->tick(0.02);

        $this->assertSame('stopped', $c->fresh()->state);
        $this->assertFalse(@stream_socket_client("tcp://127.0.0.1:{$port}", $e, $m, 1));
    }
}
