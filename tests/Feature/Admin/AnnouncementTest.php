<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_announcement_reaches_every_user_and_can_be_read(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $users = User::factory()->count(3)->create();

        $this->actingAs($admin)
            ->post('/admin/announcements', ['title' => 'Maintenance', 'body' => "Tonight\nat 2 AM", 'audience' => ''])
            ->assertSessionHas('success');

        $this->assertSame(4, Announcement::query()->sole()->recipients_count);
        $this->assertDatabaseCount('notifications', 4);
        $this->actingAs($users->first())->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('notifications.data.0.kind', 'announcement')
            ->where('notifications.data.0.title', 'Maintenance')
            ->where('notifications.data.0.body', "Tonight\nat 2 AM"));
        $this->from('/notifications')
            ->post("/notifications/{$users->first()->notifications()->sole()->id}/read")
            ->assertRedirect('/notifications');
    }

    public function test_announcement_for_one_role_reaches_only_that_role(): void
    {
        $isp = User::factory()->role(UserRole::Isp)->create();
        $user = User::factory()->create();

        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->post('/admin/announcements', ['title' => 'For ISPs', 'body' => 'Hello', 'audience' => 'isp']);

        $this->assertSame(1, $isp->notifications()->count());
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_incomplete_announcement_or_unknown_audience_is_refused(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->post('/admin/announcements', ['title' => '', 'body' => str_repeat('a', 1001), 'audience' => 'everyone'])
            ->assertSessionHasErrors(['title', 'body', 'audience']);

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_other_roles_cannot_send_announcements(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Reseller)->create());

        $this->get('/admin/announcements')->assertForbidden();
        $this->post('/admin/announcements', ['title' => 'A', 'body' => 'B', 'audience' => ''])->assertForbidden();

        $this->assertDatabaseCount('announcements', 0);

        $announcement = Announcement::factory()->create();
        $this->delete("/admin/announcements/{$announcement->id}")->assertForbidden();
        $this->assertModelExists($announcement);
    }

    public function test_deleted_announcement_disappears_for_everyone_and_others_stay(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
        $user = User::factory()->create();
        $this->post('/admin/announcements', ['title' => 'Wrong', 'body' => 'B', 'audience' => '']);
        $this->post('/admin/announcements', ['title' => 'Right', 'body' => 'B', 'audience' => '']);

        $this->delete('/admin/announcements/'.Announcement::query()->where('title', 'Wrong')->sole()->id)->assertSessionHas('success');

        $this->assertSame(['Right'], Announcement::query()->pluck('title')->all());
        $this->assertSame(['Right'], $user->notifications()->get()->pluck('data.title')->all());
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_deleting_a_user_deletes_their_notifications(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $user = User::factory()->create();
        $this->actingAs($admin)->post('/admin/announcements', ['title' => 'A', 'body' => 'B', 'audience' => 'user']);

        $this->delete("/admin/users/{$user->id}");

        $this->assertDatabaseCount('notifications', 0);
    }
}
