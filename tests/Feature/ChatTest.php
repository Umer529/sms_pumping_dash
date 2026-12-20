<?php

namespace Tests\Feature;

use App\Models\ChatRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    private User $client;

    private User $otherAgent;

    private User $otherClient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->agent = User::factory()->agent()->create(['chat_name' => 'Agent Desk']);
        $this->client = User::factory()->client($this->agent)->create(['username' => 'client_mine']);
        $this->otherAgent = User::factory()->agent()->create();
        $this->otherClient = User::factory()->client($this->otherAgent)->create(['username' => 'client_theirs']);
    }

    private function directRoom(User $owner, User $peer): ChatRoom
    {
        return ChatRoom::create(['kind' => ChatRoom::DIRECT, 'owner_id' => $owner->id, 'peer_id' => $peer->id]);
    }

    private function say(User $who, ChatRoom $room, string $text)
    {
        return $this->actingAs($who)->postJson(route('chat.send', $room), ['body' => $text]);
    }

    public function test_opening_chat_creates_the_upline_and_broadcast_rooms(): void
    {
        $this->actingAs($this->agent)->get(route('chat.index'))->assertOk();

        $this->assertDatabaseHas('chat_rooms', ['kind' => 'direct', 'owner_id' => $this->admin->id, 'peer_id' => $this->agent->id]);
        $this->assertDatabaseHas('chat_rooms', ['kind' => 'broadcast', 'owner_id' => $this->agent->id]);
    }

    public function test_a_client_gets_a_room_with_its_own_agent_and_no_broadcast_of_its_own(): void
    {
        $this->actingAs($this->client)->get(route('chat.index'))->assertOk();

        $this->assertDatabaseHas('chat_rooms', ['kind' => 'direct', 'owner_id' => $this->agent->id, 'peer_id' => $this->client->id]);
        $this->assertDatabaseMissing('chat_rooms', ['kind' => 'broadcast', 'owner_id' => $this->client->id]);
    }

    public function test_an_agent_can_start_a_room_with_its_own_client(): void
    {
        $this->actingAs($this->agent)->post(route('chat.start', $this->client))->assertRedirect();

        $this->assertDatabaseHas('chat_rooms', ['owner_id' => $this->agent->id, 'peer_id' => $this->client->id]);
    }

    public function test_starting_twice_reuses_the_room(): void
    {
        $this->actingAs($this->agent)->post(route('chat.start', $this->client));
        $this->actingAs($this->agent)->post(route('chat.start', $this->client));

        $this->assertSame(1, ChatRoom::where('peer_id', $this->client->id)->count());
    }

    public function test_an_agent_cannot_start_a_room_with_another_agents_client(): void
    {
        $this->actingAs($this->agent)->post(route('chat.start', $this->otherClient))->assertNotFound();

        $this->assertDatabaseMissing('chat_rooms', ['peer_id' => $this->otherClient->id]);
    }

    public function test_both_sides_of_a_direct_room_can_talk(): void
    {
        $room = $this->directRoom($this->agent, $this->client);

        $this->say($this->agent, $room, 'hello')->assertCreated()->assertJson(['mine' => true, 'body' => 'hello']);
        $this->say($this->client, $room, 'hi back')->assertCreated();

        $this->assertSame(2, $room->messages()->count());
    }

    public function test_an_outsider_cannot_read_or_write_a_room(): void
    {
        $room = $this->directRoom($this->agent, $this->client);
        $this->say($this->agent, $room, 'private');

        $this->actingAs($this->otherAgent)->getJson(route('chat.poll', $room))->assertNotFound();
        $this->say($this->otherAgent, $room, 'intrusion')->assertNotFound();
        $this->actingAs($this->otherAgent)->get(route('chat.index', ['room' => $room->id]))
            ->assertOk()
            ->assertDontSee('private');
    }

    public function test_paused_replies_stop_the_client_but_not_the_owner(): void
    {
        $room = $this->directRoom($this->agent, $this->client);
        $this->actingAs($this->agent)->patch(route('chat.replies', $room), ['open' => 0]);

        $this->say($this->client, $room, 'can I?')->assertForbidden();
        $this->say($this->agent, $room, 'owner still can')->assertCreated();
    }

    public function test_only_the_owner_can_toggle_replies(): void
    {
        $room = $this->directRoom($this->agent, $this->client);

        $this->actingAs($this->client)->patch(route('chat.replies', $room), ['open' => 0])->assertForbidden();
        $this->assertTrue($room->fresh()->replies_open);
    }

    public function test_the_broadcast_room_reaches_the_owners_clients_only(): void
    {
        $room = ChatRoom::create(['kind' => ChatRoom::BROADCAST, 'owner_id' => $this->agent->id]);
        $this->say($this->agent, $room, 'new ranges today')->assertCreated();

        $this->actingAs($this->client)->getJson(route('chat.poll', $room))
            ->assertOk()->assertJsonPath('messages.0.body', 'new ranges today');
        $this->actingAs($this->otherClient)->getJson(route('chat.poll', $room))->assertNotFound();
    }

    public function test_clients_cannot_post_into_the_broadcast_room(): void
    {
        $room = ChatRoom::create(['kind' => ChatRoom::BROADCAST, 'owner_id' => $this->agent->id]);

        $this->say($this->client, $room, 'reply all')->assertForbidden();
    }

    public function test_a_writer_to_clients_needs_a_chat_name_first(): void
    {
        $this->agent->forceFill(['chat_name' => null])->save();
        $room = $this->directRoom($this->agent, $this->client);

        $this->say($this->agent, $room, 'hello')->assertStatus(422);
    }

    public function test_poll_returns_only_newer_messages_and_marks_them_read(): void
    {
        $room = $this->directRoom($this->agent, $this->client);
        $first = $this->say($this->agent, $room, 'one')->json('id');
        $this->say($this->agent, $room, 'two');

        $this->actingAs($this->client)->getJson(route('chat.poll', ['room' => $room, 'after' => $first]))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'two')
            ->assertJsonPath('messages.0.mine', false);

        $this->actingAs($this->client)->getJson(route('chat.poll', $room))
            ->assertJsonPath('unread', []);
    }

    public function test_unread_counts_show_the_other_sides_messages(): void
    {
        $room = $this->directRoom($this->agent, $this->client);
        $this->say($this->agent, $room, 'one');
        $this->say($this->agent, $room, 'two');

        $this->actingAs($this->client)->get(route('chat.index'))
            ->assertOk()
            ->assertSee('data-unread="2"', false);
    }

    public function test_message_bodies_are_escaped(): void
    {
        $room = $this->directRoom($this->agent, $this->client);
        $this->say($this->agent, $room, '<script>alert(1)</script>');

        $this->actingAs($this->client)->get(route('chat.index', ['room' => $room->id]))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_locking_needs_a_pin_set(): void
    {
        $room = $this->directRoom($this->agent, $this->client);

        $this->actingAs($this->agent)->post(route('chat.lock', $room))->assertSessionHasErrors('pin');
    }

    public function test_a_locked_room_hides_its_messages_until_unlocked(): void
    {
        $this->agent->forceFill(['chat_pin_hash' => Hash::make('1234')])->save();
        $room = $this->directRoom($this->agent, $this->client);
        $this->say($this->agent, $room, 'secret plan');

        $this->actingAs($this->agent)->post(route('chat.lock', $room));

        $this->actingAs($this->agent)->get(route('chat.index', ['room' => $room->id]))
            ->assertSee('This conversation is locked')
            ->assertDontSee('secret plan');
        $this->actingAs($this->agent)->getJson(route('chat.poll', $room))->assertJson(['locked' => true, 'messages' => []]);
        $this->say($this->agent, $room, 'while locked')->assertStatus(423);

        $this->actingAs($this->agent)->post(route('chat.unlock', $room), ['pin' => '9999'])->assertSessionHasErrors('pin');
        $this->actingAs($this->agent)->post(route('chat.unlock', $room), ['pin' => '1234'])
            ->assertSessionHas('chat_unlocked.' . $room->id);

        // The test client drops the session cookie between requests, so replay the unlock.
        $this->actingAs($this->agent)
            ->withSession(['chat_unlocked' => [$room->id => now()->addMinutes(5)->timestamp]])
            ->get(route('chat.index', ['room' => $room->id]))
            ->assertSee('secret plan');

        // And an expired unlock locks it again.
        $this->actingAs($this->agent)
            ->withSession(['chat_unlocked' => [$room->id => now()->subSecond()->timestamp]])
            ->get(route('chat.index', ['room' => $room->id]))
            ->assertDontSee('secret plan');
    }

    public function test_my_lock_does_not_hide_the_room_from_the_other_side(): void
    {
        $this->agent->forceFill(['chat_pin_hash' => Hash::make('1234')])->save();
        $room = $this->directRoom($this->agent, $this->client);
        $this->say($this->agent, $room, 'visible to client');
        $this->actingAs($this->agent)->post(route('chat.lock', $room));

        $this->actingAs($this->client)->get(route('chat.index', ['room' => $room->id]))
            ->assertSee('visible to client');
    }

    public function test_changing_an_existing_pin_needs_the_current_one(): void
    {
        $this->agent->forceFill(['chat_pin_hash' => Hash::make('1234')])->save();

        $this->actingAs($this->agent)->put(route('chat.settings'), [
            'chat_name' => 'Desk', 'pin' => '5555', 'pin_confirmation' => '5555', 'current_pin' => '0000',
        ])->assertSessionHasErrors('current_pin');

        $this->assertTrue(Hash::check('1234', $this->agent->fresh()->chat_pin_hash));
    }

    public function test_settings_save_the_chat_name_and_pin(): void
    {
        $this->actingAs($this->client)->put(route('chat.settings'), [
            'chat_name' => 'Mine', 'pin' => '4321', 'pin_confirmation' => '4321',
        ])->assertSessionHasNoErrors();

        $fresh = $this->client->fresh();
        $this->assertSame('Mine', $fresh->chat_name);
        $this->assertTrue(Hash::check('4321', $fresh->chat_pin_hash));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('chat.index'))->assertRedirect(route('login'));
    }
}
