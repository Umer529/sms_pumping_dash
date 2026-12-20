<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function publish(string $audience, string $headline): News
    {
        return News::create([
            'headline' => $headline,
            'body' => "Body of $headline",
            'audience' => $audience,
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_admin_can_publish_edit_and_delete_news(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.news.store'), [
                'headline' => 'Access Update',
                'body' => 'Now you can check the access on the test panel',
                'audience' => 'everyone',
            ])
            ->assertRedirect();

        $item = News::firstOrFail();
        $this->assertSame('everyone', $item->audience);
        $this->assertSame($this->admin->id, $item->created_by);

        $this->actingAs($this->admin)
            ->put(route('admin.news.update', $item), [
                'headline' => 'Access Update v2',
                'body' => 'Updated text',
                'audience' => 'agents',
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertSame('Access Update v2', $item->headline);
        $this->assertSame('agents', $item->audience);

        $this->actingAs($this->admin)
            ->delete(route('admin.news.destroy', $item))
            ->assertRedirect();
        $this->assertSame(0, News::count());
    }

    public function test_an_unknown_audience_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.news.store'), [
                'headline' => 'Bad',
                'body' => 'Bad',
                'audience' => 'hackers',
            ])
            ->assertSessionHasErrors('audience');

        $this->assertSame(0, News::count());
    }

    public function test_headline_and_body_are_required(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.news.store'), ['audience' => 'everyone'])
            ->assertSessionHasErrors(['headline', 'body']);
    }

    public function test_index_lists_items_and_honours_the_date_filter(): void
    {
        $this->publish('clients', 'Client Notice');

        $this->actingAs($this->admin)
            ->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee('Client Notice')
            ->assertSee('Clients');

        $this->actingAs($this->admin)
            ->get(route('admin.news.index', [
                'from' => now()->subDays(40)->format('Y-m-d 00:00:00'),
                'to' => now()->subDays(30)->format('Y-m-d 23:59:59'),
            ]))
            ->assertOk()
            ->assertSee('No news in this period.');
    }

    public function test_each_role_sees_only_its_own_audience(): void
    {
        $this->publish('everyone', 'For Everyone');
        $this->publish('agents', 'For Agents');
        $this->publish('clients', 'For Clients');

        $agent = User::factory()->agent()->create();
        $client = User::factory()->client($agent)->create();
        $manager = User::factory()->manager()->create();

        $this->actingAs($agent)->get(route('dashboard'))
            ->assertSee('For Everyone')->assertSee('For Agents')->assertDontSee('For Clients');

        $this->actingAs($client)->get(route('dashboard'))
            ->assertSee('For Everyone')->assertSee('For Clients')->assertDontSee('For Agents');

        // Managers read the agent-side announcements.
        $this->actingAs($manager)->get(route('dashboard'))
            ->assertSee('For Agents')->assertDontSee('For Clients');

        // The admin manages them all, so sees the lot.
        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertSee('For Everyone')->assertSee('For Agents')->assertSee('For Clients');
    }

    public function test_dashboard_hides_the_panel_when_there_is_no_news(): void
    {
        $this->actingAs(User::factory()->agent()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('News &amp; Updates', false);
    }

    public function test_non_admin_cannot_manage_news(): void
    {
        $item = $this->publish('everyone', 'Locked');
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)->get(route('admin.news.index'))->assertForbidden();
        $this->actingAs($agent)->post(route('admin.news.store'), [
            'headline' => 'x', 'body' => 'y', 'audience' => 'everyone',
        ])->assertForbidden();
        $this->actingAs($agent)->delete(route('admin.news.destroy', $item))->assertForbidden();

        $this->assertSame(1, News::count());
    }
}
