<?php

namespace App\Smpp;

use App\Models\Connection;
use App\Models\Setting;
use App\Models\SmsMessage;
use App\Services\SmsIngestService;
use App\Support\SmsPartitionManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The SMPP gateway: one select() loop over every enabled SMPP connection.
 *
 *  smpp_receive / server  providers bind to our port and submit SMS -> ingest
 *  smpp_receive / client  we bind to the provider and take deliver_sm -> ingest
 *  smpp_send    / server  the customer binds to us; we deliver_sm the owner's SMS
 *  smpp_send    / client  we bind to the customer and submit_sm the owner's SMS
 *
 * The panel only edits rows; this loop re-reads them every few seconds and
 * rebuilds any connection whose settings changed, so Stop/Restart/Edit act
 * within one reconcile.
 */
final class Engine
{
    public const TEST_KEY = 'smpp:test:';

    private const RETRY_AFTER = 30.0;

    private const BIND_TIMEOUT = 30.0;

    /** @var array<int, array{model: Connection, fp: string, listener: mixed, retryAt: float, cursor: ?int, sentAt: float, sentInSecond: int}> */
    private array $conns = [];

    /** @var array<int, Session> spl_object_id => session */
    private array $sessions = [];

    private float $reconciledAt = 0;

    private ?string $partitionDay = null;

    public bool $stop = false;

    public function __construct(private string $listenHost = '0.0.0.0', private float $reconcileEvery = 5.0)
    {
    }

    public function run(): void
    {
        DB::table('connections')->whereIn('kind', ['smpp_receive', 'smpp_send'])->update(['state' => 'stopped']);

        while (! $this->stop) {
            $this->tick(1.0);
        }

        $this->shutdown();
    }

    public function tick(float $timeout): void
    {
        $now = microtime(true);
        if ($now - $this->reconciledAt >= $this->reconcileEvery) {
            $this->reconcile();
            $this->reconciledAt = $now;
        }

        $this->housekeeping($now);
        $this->select($timeout);
    }

    public function shutdown(): void
    {
        foreach (array_keys($this->conns) as $id) {
            $this->teardown($id, 'daemon stopping');
        }
    }

    // ---- connection lifecycle -------------------------------------------------

    private function reconcile(): void
    {
        try {
            $rows = Connection::whereIn('kind', ['smpp_receive', 'smpp_send'])->where('enabled', true)->get()->keyBy('id');
        } catch (Throwable $e) {
            DB::reconnect();

            return;
        }

        foreach (array_diff_key($this->conns, $rows->all()) as $id => $_) {
            $this->teardown($id, 'stopped from the panel');
        }

        foreach ($rows as $id => $c) {
            $fp = $this->fingerprint($c);
            if (isset($this->conns[$id]) && $this->conns[$id]['fp'] !== $fp) {
                $this->teardown($id, 'settings changed, rebuilding');
            }
            if (! isset($this->conns[$id])) {
                $this->conns[$id] = [
                    'model' => $c, 'fp' => $fp, 'listener' => null, 'retryAt' => 0.0,
                    'cursor' => isset($c->headers['cursor']) ? (int) $c->headers['cursor'] : null,
                    'sentAt' => 0.0, 'sentInSecond' => 0,
                ];
                $c->log('start', "starting {$c->directionLabel()} connection \"{$c->name}\"");
            } else {
                $this->conns[$id]['model'] = $c;
            }
        }
    }

    /** What, when changed, means the link must be rebuilt. Counters and cursor are left out. */
    private function fingerprint(Connection $c): string
    {
        $h = $c->headers ?? [];
        unset($h['cursor']);

        return md5(json_encode([$c->kind, $c->mode, $c->host, $c->port, $c->system_id, $c->getRawOriginal('password'),
            $c->bind_type, $c->ip_whitelist, $c->owner_id, $h]));
    }

    private function teardown(int $id, string $why): void
    {
        foreach ($this->sessionsOf($id) as $s) {
            if ($s->bound) {
                $s->send(new Pdu(Pdu::UNBIND));
                $this->flush($s);
            }
            $this->close($s, $why, false);
        }
        if ($l = $this->conns[$id]['listener'] ?? null) {
            fclose($l);
        }
        $c = $this->conns[$id]['model'] ?? null;
        unset($this->conns[$id]);

        if ($c) {
            $this->state($id, 'stopped');
            $c->log('stop', "connection \"{$c->name}\" {$why}");
        }
    }

    private function housekeeping(float $now): void
    {
        foreach ($this->conns as $id => &$cn) {
            $c = $cn['model'];

            if ($c->mode === 'server' && ! $cn['listener'] && $now >= $cn['retryAt']) {
                $this->listen($id);
            }
            if ($c->mode === 'client' && ! $this->sessionsOf($id) && $now >= $cn['retryAt']) {
                $this->dial($id);
            }
        }
        unset($cn);

        foreach ($this->sessions as $s) {
            $enquire = max(5, (int) ($this->conns[$s->connectionId]['model']->headers['enquire'] ?? 30));

            if ($s->connecting && $now - $s->openedAt > 10) {
                $this->close($s, 'connect timed out', retry: true);
            } elseif (! $s->bound && $now - $s->openedAt > self::BIND_TIMEOUT) {
                $this->close($s, 'no bind within 30s', retry: $s->dialled);
            } elseif ($s->bound && $now - $s->lastRx > 3 * $enquire) {
                $this->close($s, 'link silent for ' . (3 * $enquire) . 's', retry: true);
            } elseif ($s->bound && $now - $s->lastRx > $enquire && $now - $s->lastEnquire > $enquire) {
                $s->send(new Pdu(Pdu::ENQUIRE_LINK));
                $s->lastEnquire = $now;
            }
        }

        $this->pumpOutbound($now);
    }

    private function listen(int $id): void
    {
        $c = $this->conns[$id]['model'];
        $server = @stream_socket_server("tcp://{$this->listenHost}:{$c->port}", $errno, $error);

        if (! $server) {
            $this->conns[$id]['retryAt'] = microtime(true) + self::RETRY_AFTER;
            $this->state($id, 'error');
            $c->log('error', "cannot listen on port {$c->port}: {$error}", 'error');

            return;
        }

        stream_set_blocking($server, false);
        $this->conns[$id]['listener'] = $server;
        $this->state($id, 'listening');
        $c->log('listen', "listening on {$this->listenHost}:{$c->port} — waiting for bind");
    }

    private function dial(int $id): void
    {
        $c = $this->conns[$id]['model'];
        $this->conns[$id]['retryAt'] = microtime(true) + self::RETRY_AFTER;

        $stream = @stream_socket_client("tcp://{$c->host}:{$c->port}", $errno, $error, 10,
            STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT);

        if (! $stream) {
            $this->state($id, 'error');
            $c->log('error', "cannot reach {$c->host}:{$c->port}: {$error}", 'error');

            return;
        }

        stream_set_blocking($stream, false);
        $s = new Session($stream, $id, true, "{$c->host}:{$c->port}");
        $s->connecting = true;
        $this->sessions[spl_object_id($s)] = $s;
        $c->log('bind', "dialling out to {$c->host}:{$c->port}");
    }

    /** Socket connected: ask the far end for the bind we are configured for. */
    private function sendBind(Session $s): void
    {
        $c = $this->conns[$s->connectionId]['model'];
        $command = array_search($c->bind_type ?: 'transceiver', Pdu::BINDS, true) ?: Pdu::BIND_TRANSCEIVER;

        $s->send(new Pdu($command, body: [
            'system_id' => $c->system_id, 'password' => $c->getRawOriginal('password'),
            'system_type' => $c->headers['system_type'] ?? '',
            'addr_ton' => $c->headers['ton'] ?? 0, 'addr_npi' => $c->headers['npi'] ?? 0,
        ]));
    }

    // ---- socket loop ---------------------------------------------------------

    private function select(float $timeout): void
    {
        $read = $write = [];
        foreach ($this->conns as $cn) {
            if ($cn['listener']) {
                $read[] = $cn['listener'];
            }
        }
        foreach ($this->sessions as $s) {
            $read[] = $s->stream;
            if ($s->connecting || $s->out !== '') {
                $write[] = $s->stream;
            }
        }

        if (! $read && ! $write) {
            usleep((int) ($timeout * 1e6));

            return;
        }

        $except = null;
        if (@stream_select($read, $write, $except, (int) $timeout, (int) (fmod($timeout, 1) * 1e6)) === false) {
            return;
        }

        foreach ($write as $stream) {
            if ($s = $this->sessionFor($stream)) {
                $this->writable($s);
            }
        }
        foreach ($read as $stream) {
            if ($id = $this->listenerId($stream)) {
                $this->accept($id);
            } elseif ($s = $this->sessionFor($stream)) {
                $this->readable($s);
            }
        }
    }

    private function accept(int $id): void
    {
        $stream = @stream_socket_accept($this->conns[$id]['listener'], 0, $peer);
        if (! $stream) {
            return;
        }

        $c = $this->conns[$id]['model'];
        $ip = $peer ? preg_replace('/:\d+$/', '', $peer) : '?';
        $allowed = $c->getIps();

        if ($allowed && ! in_array($ip, $allowed, true)) {
            fclose($stream);
            $c->log('bind', "refused {$ip}: not in the allowed IPs", 'warn', $ip);

            return;
        }

        stream_set_blocking($stream, false);
        $this->sessions[spl_object_id($s = new Session($stream, $id, false, $ip))] = $s;
    }

    private function writable(Session $s): void
    {
        if ($s->connecting) {
            if (stream_socket_get_name($s->stream, true) === false) {
                $this->close($s, 'connection refused', retry: true);

                return;
            }
            $s->connecting = false;
            $this->sendBind($s);
        }
        $this->flush($s);
    }

    private function flush(Session $s): void
    {
        if ($s->out === '') {
            return;
        }
        $n = @fwrite($s->stream, $s->out);
        if ($n === false) {
            $this->close($s, 'write failed', retry: true);

            return;
        }
        $s->out = (string) substr($s->out, $n);
    }

    private function readable(Session $s): void
    {
        $chunk = @fread($s->stream, 65536);
        if ($chunk === '' || $chunk === false) {
            if (feof($s->stream)) {
                $this->close($s, 'peer closed the link', retry: true);
            }

            return;
        }

        $s->in .= $chunk;
        $s->lastRx = microtime(true);

        try {
            while (! $s->closing && ($pdu = Pdu::shift($s->in)) !== null) {
                $this->handle($s, $pdu);
            }
        } catch (\UnexpectedValueException $e) {
            $s->send(new Pdu(Pdu::GENERIC_NACK, Pdu::ESME_RSYSERR));
            $this->close($s, 'malformed PDU: ' . $e->getMessage(), retry: true);

            return;
        }

        $this->flush($s);
        if ($s->closing) {
            // A link we dialled is redialled after the back-off, whatever ended it.
            $this->close($s, 'unbound', retry: $s->dialled);
        }
    }

    // ---- PDUs ------------------------------------------------------------------

    private function handle(Session $s, Pdu $p): void
    {
        $c = $this->conns[$s->connectionId]['model'];

        if (isset(Pdu::BINDS[$p->command])) {
            $this->bindRequest($s, $c, $p);

            return;
        }
        if (isset(Pdu::BINDS[$p->command & ~Pdu::RESP]) && $p->isResponse()) {
            $this->bindResponse($s, $c, $p);

            return;
        }
        if (! $s->bound && ! $p->isResponse()) {
            $s->send($p->respond(Pdu::ESME_RINVBNDSTS));

            return;
        }

        match ($p->command) {
            Pdu::ENQUIRE_LINK => $s->send($p->respond()),
            Pdu::ENQUIRE_LINK | Pdu::RESP => null,
            Pdu::UNBIND => $this->unbind($s, $p),
            Pdu::UNBIND | Pdu::RESP => $s->closing = true,
            Pdu::SUBMIT_SM, Pdu::DELIVER_SM => $this->inbound($s, $c, $p),
            Pdu::SUBMIT_SM | Pdu::RESP, Pdu::DELIVER_SM | Pdu::RESP, Pdu::GENERIC_NACK => $this->sent($s, $c, $p),
            default => $s->send(new Pdu(Pdu::GENERIC_NACK, Pdu::ESME_RINVCMDID, $p->sequence)),
        };
    }

    private function bindRequest(Session $s, Connection $c, Pdu $p): void
    {
        if ($s->dialled || $s->bound) {
            $s->send($p->respond(Pdu::ESME_RINVBNDSTS));

            return;
        }

        $status = match (true) {
            ! hash_equals((string) $c->system_id, (string) $p->body['system_id']) => Pdu::ESME_RINVSYSID,
            ! hash_equals((string) $c->getRawOriginal('password'), (string) $p->body['password']) => Pdu::ESME_RINVPASWD,
            default => Pdu::ESME_ROK,
        };

        $s->send($p->respond($status, ['id' => Setting::get('short_name', 'ZYNTRAX')]));

        if ($status !== Pdu::ESME_ROK) {
            $c->log('bind', "bind refused for \"{$p->body['system_id']}\" from {$s->peer}: "
                . ($status === Pdu::ESME_RINVSYSID ? 'unknown system_id' : 'wrong password'), 'warn', $s->peer);
            $s->closing = true;

            return;
        }

        $s->bound = true;
        $s->bindType = Pdu::BINDS[$p->command];
        $this->state($s->connectionId, 'bound');
        $c->log('bind', "{$s->peer} bound as {$s->bindType} (system_id {$c->system_id})", 'info', $s->peer);
    }

    private function bindResponse(Session $s, Connection $c, Pdu $p): void
    {
        if ($p->status !== Pdu::ESME_ROK) {
            $this->state($s->connectionId, 'error');
            $c->log('bind', sprintf('bind rejected by %s: status 0x%02X', $s->peer, $p->status), 'error');
            $s->closing = true;
            $this->conns[$s->connectionId]['retryAt'] = microtime(true) + self::RETRY_AFTER;

            return;
        }

        $s->bound = true;
        $s->bindType = $c->bind_type ?: 'transceiver';
        $this->state($s->connectionId, 'bound');
        $c->log('bind', "bound to {$s->peer} as {$s->bindType}");
    }

    private function unbind(Session $s, Pdu $p): void
    {
        $s->send($p->respond());
        $s->closing = true;
    }

    /** An SMS arriving from the far end. */
    private function inbound(Session $s, Connection $c, Pdu $p): void
    {
        $sm = $p->body;

        // Delivery receipts for SMS we pushed: acknowledge, nothing to store.
        if ($sm['receipt']) {
            $s->send($p->respond(body: ['id' => '']));

            return;
        }

        if ($c->kind !== 'smpp_receive') {
            $s->send($p->respond(Pdu::ESME_RX_P_APPN));
            $c->log('mo', "ignored SMS from {$sm['source']}: this is a send-only connection", 'warn', $s->peer);

            return;
        }

        try {
            $id = $this->ingest($c->id, $sm['destination'], $sm['text'], $sm['source'] ?: null, $s->peer);
        } catch (Throwable $e) {
            // Not stored: a temporary error, so the provider resubmits rather than losing it.
            report($e);
            DB::reconnect();
            $s->send($p->respond(Pdu::ESME_RSYSERR));

            return;
        }

        $s->send($id === null ? $p->respond(Pdu::ESME_RX_P_APPN) : $p->respond(body: ['id' => (string) $id]));
    }

    private function ingest(int $connectionId, string $msisdn, string $text, ?string $cli, string $peer): ?int
    {
        if ($this->partitionDay !== now()->toDateString()) {
            (new SmsPartitionManager())->ensure(now());
            $this->partitionDay = now()->toDateString();
        }

        return (new SmsIngestService($msisdn, $text))->ingest($connectionId, $cli, $peer);
    }

    /** The far end's answer to an SMS we pushed. */
    private function sent(Session $s, Connection $c, Pdu $p): void
    {
        $what = $s->inflight[$p->sequence] ?? null;
        unset($s->inflight[$p->sequence]);
        if (! $what) {
            return;
        }

        $ok = $p->status === Pdu::ESME_ROK && $p->command !== Pdu::GENERIC_NACK;
        DB::table('connections')->where('id', $c->id)->update($ok
            ? ['out_count' => DB::raw('out_count + 1'), 'last_hit_at' => now()]
            : ['fail_count' => DB::raw('fail_count + 1'), 'last_hit_at' => now()]);

        if (! $ok || $what['test']) {
            $c->log('mt', sprintf('%s %s: %s', $what['test'] ? 'test SMS' : 'SMS ' . $what['sms'],
                $ok ? 'accepted' : 'refused', $ok ? 'id ' . ($p->body['id'] ?? '-') : sprintf('status 0x%02X', $p->status)),
                $ok ? 'info' : 'warn', $s->peer);
        }
    }

    // ---- outbound ----------------------------------------------------------------

    /** Push the owners' new SMS down send links, and any test SMS the panel queued. */
    private function pumpOutbound(float $now): void
    {
        foreach ($this->conns as $id => &$cn) {
            $s = $this->transmitter($id);
            if (! $s) {
                continue;
            }
            $c = $cn['model'];

            if ($tests = Cache::pull(self::TEST_KEY . $id)) {
                foreach ((array) $tests as $t) {
                    $this->push($s, $c, $t['cli'] ?? '', $t['destination'], $t['message'], null);
                }
            }

            if ($c->kind !== 'smpp_send' || ! $c->owner_id) {
                continue;
            }

            if ($now - $cn['sentAt'] >= 1) {
                $cn['sentAt'] = $now;
                $cn['sentInSecond'] = 0;
            }
            $room = min(
                max(1, (int) ($c->headers['tps'] ?? 10)) - $cn['sentInSecond'],
                max(1, (int) ($c->headers['window'] ?? 10)) - count($s->inflight),
            );
            if ($room <= 0) {
                continue;
            }

            try {
                $cn['cursor'] ??= (int) SmsMessage::max('id');
                $batch = $this->ownersSms($c->owner_id, $cn['cursor'], $room);
            } catch (Throwable $e) {
                DB::reconnect();

                continue;
            }

            foreach ($batch as $m) {
                $this->push($s, $c, (string) $m->cli, $m->msisdn, (string) $m->message, (int) $m->id);
                $cn['cursor'] = (int) $m->id;
                $cn['sentInSecond']++;
            }
            if ($batch->isNotEmpty()) {
                // shortcut: the cursor moves on submit, so SMS in flight when a link drops are not resent; add a resend queue if customers need guaranteed delivery.
                DB::table('connections')->where('id', $id)
                    ->update(['headers' => DB::raw("coalesce(headers, '{}'::jsonb) || jsonb_build_object('cursor', {$cn['cursor']})")]);
            }
        }
        unset($cn);
    }

    /** Delivered SMS of the owner or anyone under them, after the cursor. Ingest leaves manager_id empty, hence the parent lookup. */
    private function ownersSms(int $owner, int $after, int $limit)
    {
        return SmsMessage::where('id', '>', $after)
            ->where('status', 'delivered')
            ->where(fn ($q) => $q->where('manager_id', $owner)->orWhere('agent_id', $owner)->orWhere('client_id', $owner)
                ->orWhereIn('agent_id', fn ($u) => $u->select('id')->from('users')->where('parent_id', $owner)))
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'msisdn', 'cli', 'message']);
    }

    private function push(Session $s, Connection $c, string $from, string $to, string $text, ?int $smsId): void
    {
        $seq = $s->nextSeq();
        $alpha = $from !== '' && ! ctype_digit($from);

        $s->send(new Pdu($s->dialled ? Pdu::SUBMIT_SM : Pdu::DELIVER_SM, 0, $seq, [
            'source' => $from, 'source_ton' => $alpha ? 5 : 1, 'source_npi' => $alpha ? 0 : 1,
            'destination' => $to, 'dest_ton' => (int) ($c->headers['ton'] ?? 1), 'dest_npi' => (int) ($c->headers['npi'] ?? 1),
            'text' => $text,
        ]));
        $s->inflight[$seq] = ['sms' => $smsId, 'test' => $smsId === null];
    }

    // ---- helpers -------------------------------------------------------------------

    private function close(Session $s, string $why, bool $retry = false): void
    {
        if (! isset($this->sessions[spl_object_id($s)])) {
            return;
        }
        unset($this->sessions[spl_object_id($s)]);
        @fclose($s->stream);

        $cn = $this->conns[$s->connectionId] ?? null;
        if (! $cn) {
            return;
        }

        if ($s->bound || $s->dialled) {
            $cn['model']->log('unbind', "{$s->peer}: {$why}", $retry && $s->dialled ? 'warn' : 'info', $s->peer);
        }
        if ($s->dialled && $retry) {
            $this->conns[$s->connectionId]['retryAt'] = microtime(true) + self::RETRY_AFTER;
        }

        if (! array_filter($this->sessionsOf($s->connectionId), fn (Session $o) => $o->bound)) {
            $this->state($s->connectionId, $cn['listener'] ? 'listening' : ($s->dialled && $retry ? 'error' : 'stopped'));
        }
    }

    private function transmitter(int $id): ?Session
    {
        foreach ($this->sessionsOf($id) as $s) {
            if ($s->canTransmit()) {
                return $s;
            }
        }

        return null;
    }

    /** @return Session[] */
    private function sessionsOf(int $id): array
    {
        return array_values(array_filter($this->sessions, fn (Session $s) => $s->connectionId === $id));
    }

    private function sessionFor($stream): ?Session
    {
        foreach ($this->sessions as $s) {
            if ($s->stream === $stream) {
                return $s;
            }
        }

        return null;
    }

    private function listenerId($stream): ?int
    {
        foreach ($this->conns as $id => $cn) {
            if ($cn['listener'] === $stream) {
                return $id;
            }
        }

        return null;
    }

    private function state(int $id, string $state): void
    {
        try {
            DB::table('connections')->where('id', $id)->update(['state' => $state]);
        } catch (Throwable) {
            DB::reconnect();
        }
    }

    /** For tests: the sessions currently open. */
    public function sessionCount(): int
    {
        return count($this->sessions);
    }
}
