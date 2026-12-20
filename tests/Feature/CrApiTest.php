<?php

namespace Tests\Feature;

use App\Models\Connection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrApiTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'IMS Agent',
            'url' => 'https://upstream.example.com/api/get-sms',
            'auth_type' => 'bearer',
            'token' => 'tok_123',
            'method' => 'GET',
            'poll_seconds' => 1,
            'enabled' => 1,
        ], $overrides);
    }

    public function test_admin_creates_a_connection_with_extra_headers_and_a_field_map(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.crapi.store'), $this->payload([
                'auth_type' => 'url_token',
                'header_name' => 'token',
                'extra_headers' => '{"X-Account":"zenix"}',
                'field_map' => '{"msisdn":"to","message":"text"}',
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $connection = Connection::where('kind', 'cr_api')->firstOrFail();

        $this->assertSame('url_token', $connection->headers['auth_type']);
        $this->assertSame(['X-Account' => 'zenix'], $connection->headers['extra']);
        $this->assertSame(['msisdn' => 'to', 'message' => 'text'], $connection->field_map);
        $this->assertSame('listening', $connection->state);
    }

    public function test_blank_json_fields_are_stored_as_null(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.crapi.store'), $this->payload(['extra_headers' => '', 'field_map' => '']))
            ->assertSessionHasNoErrors();

        $connection = Connection::where('kind', 'cr_api')->firstOrFail();

        $this->assertNull($connection->headers['extra']);
        $this->assertNull($connection->field_map);
    }

    /** A JSON list or a scalar would break the poller's key lookups. */
    public function test_json_fields_reject_anything_that_is_not_an_object(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['[1,2,3]', '"just a string"', '{broken'] as $bad) {
            $this->actingAs($admin)
                ->post(route('admin.crapi.store'), $this->payload(['extra_headers' => $bad]))
                ->assertSessionHasErrors('extra_headers');
        }

        $this->assertSame(0, Connection::where('kind', 'cr_api')->count());
    }

    public function test_an_unknown_auth_type_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.crapi.store'), $this->payload(['auth_type' => 'magic']))
            ->assertSessionHasErrors('auth_type');

        $this->assertSame(0, Connection::where('kind', 'cr_api')->count());
    }

    public function test_the_page_lists_connections_and_blocks_non_admins(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.crapi.store'), $this->payload())
            ->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.crapi.index'))
            ->assertOk()
            ->assertSee('IMS Agent')
            ->assertSee('polling');

        $this->actingAs(User::factory()->agent()->create())
            ->get(route('admin.crapi.index'))
            ->assertForbidden();
    }
}
