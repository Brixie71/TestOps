<?php

namespace Tests\Feature\Notifications;

use App\Actions\AddProjectMemberAction;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserNotificationPreference;
use App\Services\Notifications\SystemAnnouncementNotificationService;
use Database\Seeders\ProjectAuthorizationPermissionSeeder;
use Database\Seeders\ProjectRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder)->run();
        (new ProjectRoleSeeder)->run();
        (new ProjectAuthorizationPermissionSeeder)->run();

        Mail::fake();
    }

    public function test_the_bell_splits_new_from_earlier_and_shows_the_unread_count(): void
    {
        $user = User::factory()->create();

        UserNotification::factory()->for($user)->create(['title' => 'Fresh addition']);
        UserNotification::factory()->for($user)->create(['title' => 'Second fresh']);
        UserNotification::factory()->for($user)->create(['title' => 'Third fresh']);
        UserNotification::factory()->for($user)->read()->create(['title' => 'Old news']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSeeText('3 unread');
        $response->assertSeeText('Mark all read');
        $response->assertSeeText('Fresh addition');
        $response->assertSeeText('Old news');
        $response->assertSeeText('Earlier');
    }

    public function test_the_bell_badge_is_hidden_when_nothing_is_unread(): void
    {
        $user = User::factory()->create();

        UserNotification::factory()->for($user)->read()->create();

        $badge = $this->badgeTag($this->actingAs($user)->get(route('dashboard'))->getContent());

        $this->assertStringContainsString('hidden', $badge);
        $this->assertStringNotContainsString('inline-flex', $badge);
    }

    public function test_the_bell_badge_shows_the_count_while_an_unread_notification_exists(): void
    {
        $user = User::factory()->create();

        UserNotification::factory()->for($user)->create();

        $badge = $this->badgeTag($this->actingAs($user)->get(route('dashboard'))->getContent());

        $this->assertStringContainsString('inline-flex', $badge);
        $this->assertStringNotContainsString('hidden', $badge);
    }

    public function test_only_the_recipient_can_mark_a_notification_read(): void
    {
        $recipient = User::factory()->create();
        $stranger = User::factory()->create();
        $notification = UserNotification::factory()->for($recipient)->create();

        $this->actingAs($stranger)
            ->postJson(route('notifications.read', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($recipient)
            ->postJson(route('notifications.read', $notification))
            ->assertOk()
            ->assertJson(['unread' => 0]);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_read_clears_only_the_recipients_own_notifications(): void
    {
        $recipient = User::factory()->create();
        $stranger = User::factory()->create();

        UserNotification::factory()->for($recipient)->count(2)->create();
        $strangerNotification = UserNotification::factory()->for($stranger)->create();

        $this->actingAs($recipient)
            ->post(route('notifications.read-all'))
            ->assertRedirect()
            ->assertSessionHas('status', 'All notifications marked as read.');

        $this->assertSame(0, $recipient->userNotifications()->unread()->count());
        $this->assertSame(1, $stranger->userNotifications()->unread()->count());
        $this->assertNull($strangerNotification->fresh()->read_at);
    }

    public function test_the_feed_returns_only_notifications_newer_than_the_cursor(): void
    {
        $recipient = User::factory()->create();

        $older = UserNotification::factory()->for($recipient)->create();
        $newer = UserNotification::factory()->for($recipient)->create();
        UserNotification::factory()->for(User::factory())->create();

        $response = $this->actingAs($recipient)
            ->getJson(route('notifications.feed', ['after' => $older->getKey()]));

        $response->assertOk()
            ->assertJsonPath('unread', 2)
            ->assertJsonPath('max_id', (int) $newer->getKey())
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', (int) $newer->getKey())
            ->assertJsonPath('items.0.read', false);
    }

    public function test_adding_a_member_records_in_app_notifications_for_the_member_and_the_owner_only(): void
    {
        $project = Project::factory()->create();
        $owner = $project->owner;
        $actor = $this->systemUser('SUPER_ADMIN');
        $member = User::factory()->create();

        $this->app->make(AddProjectMemberAction::class)
            ->execute($actor, $project, $member, $this->projectRole('PROJECT_VIEWER')->getKey(), 'In-app notification coverage');

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $member->getKey(),
            'type' => 'project_activity',
            'title' => 'Project activity: '.$project->name,
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $owner->getKey(),
            'type' => 'project_activity',
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $actor->getKey(),
        ]);

        $notification = $member->userNotifications()->firstOrFail();

        $this->assertStringContainsString('added', (string) $notification->body);
        $this->assertNull($notification->read_at);
    }

    public function test_a_disabled_project_activity_preference_creates_no_in_app_notification(): void
    {
        $project = Project::factory()->create();
        $actor = $this->systemUser('SUPER_ADMIN');
        $member = User::factory()->create();

        UserNotificationPreference::query()->create([
            'user_id' => $member->getKey(),
            'project_activity_enabled' => false,
            'system_announcements_enabled' => true,
        ]);

        $this->app->make(AddProjectMemberAction::class)
            ->execute($actor, $project, $member, $this->projectRole('PROJECT_VIEWER')->getKey(), 'Suppressed in-app coverage');

        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $member->getKey(),
        ]);
    }

    public function test_an_announcement_creates_one_in_app_notification_per_active_account(): void
    {
        User::factory()->count(3)->create();
        $invited = User::factory()->invited()->create();

        $counts = $this->app->make(SystemAnnouncementNotificationService::class)
            ->sendToActiveAccounts('Maintenance window', 'Saturday 02:00 UTC.');

        $this->assertSame(3, $counts['recipients']);
        $this->assertSame(3, UserNotification::query()->where('title', 'Maintenance window')->count());
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $invited->getKey(),
        ]);
    }

    public function test_guests_cannot_reach_the_inbox_endpoints(): void
    {
        $notification = UserNotification::factory()->create();

        $this->getJson(route('notifications.feed'))->assertUnauthorized();
        $this->post(route('notifications.read-all'))->assertRedirect(route('login'));
        $this->post(route('notifications.read', $notification))->assertRedirect(route('login'));
    }

    /**
     * The rendered badge opening tag, so display classes can be asserted
     * without depending on the rest of the page markup.
     */
    private function badgeTag(string $html): string
    {
        preg_match('/<span\s+data-notification-badge\b[^>]*>/s', $html, $matches);

        return $matches[0] ?? '';
    }

    private function systemUser(string $code): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('code', $code)->where('scope', 'system')->firstOrFail();
        $user->role()->associate($role);
        $user->save();

        return $user;
    }

    private function projectRole(string $code): Role
    {
        return Role::query()->firstOrCreate(
            ['code' => $code, 'scope' => 'project'],
            [
                'name' => ucwords(str_replace(['.', '_'], ' ', $code)),
                'description' => 'Test helper project role.',
            ],
        );
    }
}
