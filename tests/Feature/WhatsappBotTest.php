<?php

namespace Tests\Feature;

use App\Models\NumberRange;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WhatsappBotTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret-0123456789';

    private User $admin;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.wa_bot.secret' => self::SECRET]);

        $this->admin = User::factory()->admin()->create();
        $this->manager = User::factory()->manager($this->admin)->create();
    }

    private function say(string $phone, string $text): ?string
    {
        return $this->postJson(route('api.wa.message'), ['phone' => $phone, 'text' => $text], ['X-Bot-Secret' => self::SECRET])
            ->assertOk()
            ->json('reply');
    }

    public function test_bridge_rejects_a_wrong_or_missing_secret(): void
    {
        $this->postJson(route('api.wa.sync'), ['status' => 'open'])->assertUnauthorized();
        $this->postJson(route('api.wa.message'), ['phone' => '1', 'text' => 'x'], ['X-Bot-Secret' => 'nope'])->assertUnauthorized();

        config(['services.wa_bot.secret' => '']);
        $this->postJson(route('api.wa.sync'), ['status' => 'open'], ['X-Bot-Secret' => ''])->assertUnauthorized();
    }

    public function test_pair_request_reaches_the_daemon_and_its_code_reaches_the_page(): void
    {
        $this->actingAs($this->admin)->post(route('admin.whatsapp.pair'), ['phone' => '923001234567'])->assertRedirect();
        $stamp = Setting::get('wa_pair_request');

        $this->postJson(route('api.wa.sync'), ['status' => 'closed'], ['X-Bot-Secret' => self::SECRET])
            ->assertJson(['pair' => ['stamp' => $stamp, 'phone' => '923001234567'], 'reset' => null]);

        // The daemon acks the request and reports the code it got from WhatsApp.
        $this->postJson(route('api.wa.sync'), ['status' => 'pairing', 'code' => 'ABCD1234', 'ack_pair' => $stamp], ['X-Bot-Secret' => self::SECRET])
            ->assertJson(['pair' => null]);

        $this->actingAs($this->admin)->get(route('admin.whatsapp.index'))->assertSee('ABCD1234');
    }

    public function test_unknown_number_registers_a_disabled_agent_under_the_chosen_manager(): void
    {
        $this->assertStringContainsString('not linked', $this->say('923001112222', 'hi'));
        $this->assertSame('Registration is closed right now.', $this->say('923001112222', 'register Ali'));

        Setting::put('wa_signup_manager_id', (string) $this->manager->id);
        $this->assertStringContainsString('Username: *wa923001112222*', $this->say('923001112222', 'REGISTER Ali Khan'));

        $this->assertDatabaseHas('users', [
            'username' => 'wa923001112222', 'role' => 'agent', 'status' => 'disabled',
            'parent_id' => $this->manager->id, 'created_via' => 'wa_bot', 'name' => 'Ali Khan',
        ]);
        $this->assertStringContainsString('waiting for admin approval', $this->say('+92 300 111 2222', 'ranges'));
    }

    public function test_signups_stop_at_the_daily_cap(): void
    {
        Setting::put('wa_signup_manager_id', (string) $this->manager->id);
        Setting::put('wa_daily_max_signups', '1');

        $this->say('923000000001', 'register One');
        $this->assertStringContainsString("registration limit has been reached", $this->say('923000000002', 'register Two'));
        $this->assertSame(1, User::where('created_via', 'wa_bot')->count());
    }

    public function test_active_agent_takes_numbers_within_the_caps(): void
    {
        $agent = User::factory()->agent($this->manager)->create(['phone' => '+44 7700 900123']);
        $range = NumberRange::factory()->create(['name' => 'UK Test', 'active' => true, 'daily_limit' => 0, 'max_per_agent' => 4]);
        DB::table('numbers')->insert(collect(range(1, 10))->map(fn ($i) => [
            'msisdn' => '4477009' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
            'range_id' => $range->id, 'status' => 'free', 'created_at' => now(), 'updated_at' => now(),
        ])->all());

        $this->assertStringContainsString('UK Test - 10 free', $this->say('447700900123', 'RANGES'));

        $reply = $this->say('447700900123', 'get uk test 3');
        $this->assertStringContainsString('*3 number(s) from UK Test*', $reply);
        $this->assertSame(3, substr_count($reply, '4477009'));

        // Range cap is 4: only one more fits, then none.
        $this->assertStringContainsString('*1 number(s)', $this->say('447700900123', "get #{$range->id} 5"));
        $this->assertStringContainsString('limit of 4', $this->say('447700900123', 'get UK Test 1'));
        $this->assertStringContainsString('UK Test: 4', $this->say('447700900123', 'mynumbers'));
    }

    public function test_bot_control_saves_the_signup_manager(): void
    {
        $this->actingAs($this->admin)->put(route('admin.whatsapp.saveControl'), [
            'wa_max_alloc_per_request' => 300, 'daily_max_per_agent' => 1000, 'wa_daily_max_signups' => 30,
            'wa_signup_manager_id' => $this->manager->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame((string) $this->manager->id, Setting::get('wa_signup_manager_id'));

        $this->actingAs($this->admin)->put(route('admin.whatsapp.saveControl'), [
            'wa_max_alloc_per_request' => 300, 'daily_max_per_agent' => 1000, 'wa_daily_max_signups' => 30,
            'wa_signup_manager_id' => $this->admin->id,
        ])->assertSessionHasErrors('wa_signup_manager_id');
    }
}
