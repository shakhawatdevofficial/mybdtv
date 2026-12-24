<?php

namespace Tests\Feature\Account;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\NewUserRegistered;
use App\Notifications\RoleChanged;
use App\Notifications\SignInDetailsChanged;
use App\Notifications\WelcomeUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return iterable<string, array{UserRole}>
     */
    public static function roles(): iterable
    {
        foreach (UserRole::cases() as $role) {
            yield $role->value => [$role];
        }
    }

    #[DataProvider('roles')]
    public function test_every_role_sees_its_unread_count_and_notifications(UserRole $role): void
    {
        $user = User::factory()->role($role)->create();
        $user->notify(new WelcomeUser);
        $this->actingAs($user);

        $this->get("/{$role->value}/dashboard")->assertInertia(fn (AssertableInertia $page) => $page->where('unreadNotifications', 1));
        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('account/notifications')
            ->has('notifications.data', 1)
            ->where('notifications.data.0.is_read', false));
        $this->getJson('/notifications/recent')->assertOk()->assertJson(['unread' => 1])->assertJsonCount(1, 'items');
    }

    public function test_opening_a_notification_marks_it_as_read_and_follows_its_link(): void
    {
        $user = User::factory()->create();
        $user->notify(new WelcomeUser);

        $this->actingAs($user)->post("/notifications/{$user->notifications()->sole()->id}/read")->assertRedirect('/account/profile');

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_user_cannot_read_or_delete_the_notifications_of_someone_else(): void
    {
        $owner = User::factory()->create();
        $owner->notify(new WelcomeUser);
        $id = $owner->notifications()->sole()->id;
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());

        $this->post("/notifications/{$id}/read")->assertNotFound();
        $this->delete("/notifications/{$id}")->assertNotFound();
        $this->post('/notifications/read-all');
        $this->delete('/notifications');

        $this->assertSame(1, $owner->unreadNotifications()->count());
    }

    public function test_user_can_read_all_filter_unread_and_delete(): void
    {
        $user = User::factory()->create();
        $user->notify(new WelcomeUser);
        $user->notify(new WelcomeUser);
        $this->actingAs($user);

        $this->post('/notifications/read-all');
        $this->get('/notifications?unread=1')->assertInertia(fn (AssertableInertia $page) => $page->has('notifications.data', 0));

        $this->delete("/notifications/{$user->notifications()->first()->id}");
        $this->assertSame(1, $user->notifications()->count());

        $this->delete('/notifications')->assertRedirect('/notifications');
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_guest_cannot_ask_for_notifications(): void
    {
        $this->get('/notifications')->assertRedirect('/login');
        $this->getJson('/notifications/recent')->assertUnauthorized();
    }

    public function test_registration_welcomes_the_user_and_tells_only_admins(): void
    {
        Notification::fake();
        $admin = User::factory()->role(UserRole::Admin)->create();
        $reseller = User::factory()->role(UserRole::Reseller)->create();

        $this->post('/register', [
            'name' => 'New Viewer',
            'email' => 'new@example.com',
            'phone' => '01812345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        Notification::assertSentTo(User::query()->firstWhere('email', 'new@example.com'), WelcomeUser::class);
        Notification::assertSentTo($admin, NewUserRegistered::class);
        Notification::assertNotSentTo($reseller, NewUserRegistered::class);
    }

    public function test_changing_the_password_or_email_notifies_the_user_but_a_new_name_does_not(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->patch('/account/profile', ['name' => 'New Name', 'email' => $user->email, 'phone' => $user->phone]);
        Notification::assertNothingSent();

        $this->patch('/account/profile', ['name' => 'New Name', 'email' => 'new@example.com', 'phone' => $user->phone, 'current_password' => 'password']);
        $this->put('/account/password', ['current_password' => 'password', 'password' => 'changed123', 'password_confirmation' => 'changed123']);
        Notification::assertSentToTimes($user, SignInDetailsChanged::class, 2);
    }

    public function test_role_change_by_an_admin_notifies_the_user(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->put("/admin/users/{$user->id}", ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => 'isp', 'is_active' => '1']);

        Notification::assertSentTo($user, RoleChanged::class);
        Notification::assertNotSentTo($user, SignInDetailsChanged::class);
    }
}
