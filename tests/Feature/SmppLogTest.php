<?php

namespace Tests\Feature;

use App\Models\Connection;
use App\Models\NumberRange;
use App\Models\User;
use App\Services\SmsIngestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmppLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function connection(array $overrides = []): Connection
    {
        return Connection::create(array_merge([
            'kind' => 'smpp_receive',
            'name' => 'Carrier-A',
            'mode' => 'server',
            'port' => 2775,
            'system_id' => 'carrier',
            'password' => 'secret',
            'bind_type' => 'transceiver',
            'enabled' => true,
            'state' => 'listening',
        ], $overrides));
    }

    public function test_log_page_renders_with_the_connection_summary(): void
    {
        $connection = $this->connection();
        $connection->log('listen', 'listening on 0.0.0.0:2775 — waiting for provider bind');

        $this->actingAs($this->admin)
            ->get(route('admin.smpp.log', $connection))
            ->assertOk()
            ->assertSee('CARRIER-A', false)
            ->assertSee('receive / server')
            ->assertSee('waiting for provider bind', false)
            ->assertSee('global');
    }

    public function test_level_filter_and_search_narrow_the_events(): void
    {
        $connection = $this->connection();
        $connection->log('listen', 'listening on all interfaces');
        $connection->log('bind', 'bind rejected: bad password', 'error', '10.0.0.7');

        $this->actingAs($this->admin)
            ->get(route('admin.smpp.log', [$connection, 'level' => 'error']))
            ->assertOk()
            ->assertSee('bind rejected')
            ->assertDontSee('listening on all interfaces');

        $this->actingAs($this->admin)
            ->get(route('admin.smpp.log', [$connection, 'q' => '10.0.0.7']))
            ->assertOk()
            ->assertSee('bind rejected')
            ->assertDontSee('listening on all interfaces');
    }

    public function test_an_error_level_line_becomes_the_rows_last_error(): void
    {
        $connection = $this->connection();
        $connection->log('bind', 'bind rejected: bad password', 'error');

        $this->assertSame('bind rejected: bad password', $connection->fresh()->last_error);

        $this->actingAs($this->admin)
            ->get(route('admin.smpp.index'))
            ->assertOk()
            ->assertSee('Show error details')
            ->assertSee('bind rejected: bad password');
    }

    public function test_clear_log_wipes_only_this_connections_lines(): void
    {
        $keep = $this->connection(['name' => 'Other', 'port' => 2776]);
        $keep->log('start', 'started');

        $connection = $this->connection();
        $connection->log('start', 'started');
        $connection->log('stop', 'stopped');

        $this->actingAs($this->admin)
            ->delete(route('admin.smpp.log.clear', $connection))
            ->assertRedirect();

        // Only the "log cleared" line itself remains.
        $this->assertSame(1, $connection->logs()->count());
        $this->assertStringContainsString('2 line(s) removed', $connection->logs()->first()->message);
        $this->assertSame(1, $keep->logs()->count());
    }

    public function test_stop_and_restart_write_lifecycle_lines(): void
    {
        $connection = $this->connection();

        $this->actingAs($this->admin)->post(route('admin.smpp.stop', $connection))->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.smpp.restart', $connection))->assertRedirect();

        $events = $connection->logs()->orderBy('id')->pluck('event')->all();
        $this->assertSame(['stop', 'start', 'listen'], $events);
    }

    public function test_edit_updates_the_connection_and_keeps_the_password_when_blank(): void
    {
        $connection = $this->connection();

        $this->actingAs($this->admin)
            ->put(route('admin.smpp.update', $connection), [
                'kind' => 'smpp_receive',
                'name' => 'Carrier-A renamed',
                'mode' => 'server',
                'port' => 2799,
                'system_id' => 'carrier2',
                'password' => '',
                'bind_type' => 'receiver',
                'ton' => 1, 'npi' => 1, 'enquire' => 60, 'tps' => 20, 'window' => 5,
                'enabled' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $fresh = $connection->fresh();
        $this->assertSame('Carrier-A renamed', $fresh->name);
        $this->assertSame(2799, $fresh->port);
        $this->assertSame('receiver', $fresh->bind_type);
        $this->assertSame(60, $fresh->headers['enquire']);
        $this->assertSame('secret', $fresh->getRawOriginal('password'), 'blank password must keep the stored one');
        $this->assertSame('edit', $fresh->logs()->latest('id')->first()->event);
    }

    public function test_ingest_logs_the_mo_and_moves_the_counter(): void
    {
        $connection = $this->connection();

        NumberRange::factory()->create(['prefix' => '9230', 'daily_limit' => 1000]);

        (new SmsIngestService('923001234567', 'hello'))->ingest($connection->id, 'TikTok', '95.217.90.211');

        $this->assertSame(1, $connection->fresh()->in_count);

        $log = $connection->logs()->where('event', 'mo')->first();
        $this->assertSame('submit_sm TikTok -> 923001234567 : DELIVERED', $log->message);
        $this->assertSame('95.217.90.211', $log->remote_ip);
    }

    public function test_a_non_admin_cannot_read_a_connection_log(): void
    {
        $connection = $this->connection();

        $this->actingAs(User::factory()->agent()->create())
            ->get(route('admin.smpp.log', $connection))
            ->assertForbidden();
    }
}
