<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\FilenameTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_reads_through_cache_and_put_busts_it(): void
    {
        Setting::put('currency', 'USD');
        $this->assertSame('USD', Setting::get('currency'));

        // Direct DB write is invisible until the cache is busted...
        DB::table('settings')->where('key', 'currency')->update(['value' => 'EUR']);
        $this->assertSame('USD', Setting::get('currency'), 'stale value served from cache');

        // ...and put() busts it.
        Setting::put('currency', 'GBP');
        $this->assertSame('GBP', Setting::get('currency'));
    }

    public function test_get_returns_default_for_missing_key(): void
    {
        $this->assertSame('x', Setting::get('nope', 'x'));
    }

    public function test_filename_tokens_expand(): void
    {
        $out = FilenameTemplate::render('{user}_{role}_{range}_{count}.txt', [
            'user' => 'agent7', 'role' => 'agent', 'range' => 'PK-Jazz', 'count' => 50,
        ]);
        $this->assertSame('agent7_agent_PK-Jazz_50.txt', $out);

        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}\.csv$/',
            FilenameTemplate::render('{date}.csv', [])
        );
    }

    public function test_filename_is_sanitised(): void
    {
        $out = FilenameTemplate::render('{user}.txt', ['user' => 'a/b c?']);
        $this->assertSame('a_b_c_.txt', $out);
    }

    public function test_admin_saves_settings_live(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), ['settings' => ['currency' => 'EUR']])
            ->assertRedirect();

        $this->assertSame('EUR', Setting::get('currency'));
    }

    public function test_defaults_feed_the_new_range_form(): void
    {
        Setting::put('test_numbers_per_range', '10');
        Setting::put('max_per_agent_per_range', '77');

        $html = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.ranges.create'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('name="test_number_count" value="10"', $html);
        $this->assertStringContainsString('name="max_per_agent" value="77"', $html);
    }

    public function test_public_ip_shows_on_the_http_send_page(): void
    {
        Setting::put('public_ip', '203.0.113.9');

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.http-send.index'))
            ->assertOk()
            ->assertSee('203.0.113.9');
    }

    public function test_non_admin_cannot_reach_settings(): void
    {
        $this->actingAs(User::factory()->agent()->create())
            ->get(route('admin.settings.edit'))
            ->assertForbidden();
    }
}
