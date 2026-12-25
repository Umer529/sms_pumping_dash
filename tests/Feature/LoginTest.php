<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function captcha(bool $on): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => 'login_captcha'],
            ['value' => $on ? '1' : '0', 'updated_at' => now()]
        );
    }

    public function test_a_plain_visit_to_logout_goes_to_login_without_signing_out(): void
    {
        $this->get('/logout')->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get('/logout')->assertRedirect(route('login'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_expired_form_reloads_with_a_note_instead_of_an_error(): void
    {
        // Tests skip the CSRF check, so raise the same 419 it would.
        \Illuminate\Support\Facades\Route::post('/_expired', fn () => throw new \Illuminate\Session\TokenMismatchException())->middleware('web');

        $this->from('/login')->post('/_expired', ['username' => 'bosco', 'password' => 'secret'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('session')
            ->assertSessionHasInput('username', 'bosco')
            ->assertSessionMissing('_old_input.password');
        $this->postJson('/_expired')->assertStatus(419);
    }

    public function test_login_page_renders(): void
    {
        $this->captcha(false);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Please sign in to continue.');
    }

    public function test_captcha_toggle_removes_the_field_entirely(): void
    {
        $this->captcha(false);
        $this->get('/login')->assertDontSee('name="captcha"', false);

        $this->captcha(true);
        $this->get('/login')->assertSee('name="captcha"', false);
    }

    public function test_valid_credentials_sign_in_and_stamp_last_login(): void
    {
        $this->captcha(false);
        $user = User::factory()->admin()->create(['username' => 'admin']);

        $this->post('/login', [
            'username' => 'admin',
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(DB::table('users')->where('id', $user->id)->value('last_login_at'));
        $this->assertDatabaseHas('activity_log', ['actor_id' => $user->id, 'action' => 'login']);
    }

    public function test_bad_password_is_rejected_and_logged(): void
    {
        $this->captcha(false);
        User::factory()->admin()->create(['username' => 'admin']);

        $this->post('/login', [
            'username' => 'admin',
            'password' => 'wrong',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_log', ['action' => 'login_failed']);
    }

    public function test_disabled_account_cannot_hold_a_session(): void
    {
        $this->captcha(false);
        User::factory()->admin()->disabled()->create(['username' => 'ghost']);

        $this->post('/login', [
            'username' => 'ghost',
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_log', ['action' => 'login_blocked']);
    }

    public function test_wrong_captcha_answer_blocks_login(): void
    {
        $this->captcha(true);
        User::factory()->admin()->create(['username' => 'admin']);

        $this->withSession(['captcha_answer' => 7])
            ->post('/login', [
                'username' => 'admin',
                'password' => 'password',
                'captcha' => 99,
            ])->assertSessionHasErrors('captcha');

        $this->assertGuest();
    }

    public function test_throttled_after_five_failures(): void
    {
        $this->captcha(false);
        User::factory()->admin()->create(['username' => 'admin']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'admin', 'password' => 'wrong']);
        }

        $this->post('/login', ['username' => 'admin', 'password' => 'password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_logout_clears_the_session(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_log', ['actor_id' => $user->id, 'action' => 'logout']);
    }

    public function test_links_use_https_behind_the_https_proxy(): void
    {
        $this->get('/login', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSee('action="https://', false);
    }

    public function test_session_cookie_is_secure_only_on_https_visits(): void
    {
        config(['session.secure' => true]);
        $name = config('session.cookie');

        $this->assertFalse($this->get('/login')->getCookie($name, false)->isSecure());
        $this->assertTrue($this->get('/login', ['X-Forwarded-Proto' => 'https'])->getCookie($name, false)->isSecure());
    }
}
