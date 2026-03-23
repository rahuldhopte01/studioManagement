<?php

namespace Tests\Feature;

use App\Models\NoticeBoard;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\User;
use App\Services\NotificationCenterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotificationCenterFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_open_notification_center_and_mark_notifications_read(): void
    {
        [$platformOwner, $tenantOwner, $studioAdmin, $employee, $tenant] = $this->seedPortalUsers();

        app(NotificationCenterService::class)->notifyLifecycleReminder($tenant, 'trial_expiring');
        app(NotificationCenterService::class)->notifyNewUserInviteCreated($employee);

        $this->actingAs($tenantOwner)
            ->get(route('notifications.count'))
            ->assertOk()
            ->assertJson(['count' => 1]);

        $this->actingAs($tenantOwner)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notification Center')
            ->assertSee('Trial expiring soon');

        $tenantNotificationId = $tenantOwner->fresh()->notifications()->latest()->first()->id;

        $this->actingAs($tenantOwner)
            ->post(route('notifications.mark-read', $tenantNotificationId))
            ->assertOk()
            ->assertJson(['status' => 'success', 'count' => 0]);

        $this->actingAs($platformOwner)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Tenant trial expiring');

        $this->actingAs($platformOwner)
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertSee('portal-notification-trigger', false);

        $this->actingAs($employee)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Your account is ready');

        $this->actingAs($studioAdmin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('portal-notification-trigger', false);
    }

    public function test_notice_board_notifications_only_go_to_targeted_studio_users(): void
    {
        [, $tenantOwner, $studioAdmin, $employee, $tenant, $studio] = $this->seedPortalUsers();

        $otherStudio = Studio::create([
            'name' => 'Studio Two',
            'created_by' => $tenantOwner->id,
            'tenant_id' => $tenant->id,
        ]);

        $otherEmployee = User::create([
            'name' => 'Other Employee',
            'email' => 'other.employee@example.com',
            'password' => Hash::make('1234'),
            'parent' => $tenantOwner->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $tenantOwner->id,
            'studio_id' => $otherStudio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $noticeBoard = NoticeBoard::create([
            'tenant_id' => $tenant->id,
            'title' => 'Notice for Studio One',
            'description' => 'Visible only to studio one members.',
            'publish_date' => now(),
            'created_by' => $tenantOwner->id,
        ]);

        $noticeBoard->studios()->sync([$studio->id]);

        app(NotificationCenterService::class)->notifyNoticeBoardPublished($noticeBoard->fresh('studios'));

        $this->assertSame(1, $studioAdmin->fresh()->unreadNotifications()->count());
        $this->assertSame(1, $employee->fresh()->unreadNotifications()->count());
        $this->assertSame(0, $otherEmployee->fresh()->unreadNotifications()->count());

        $this->actingAs($employee)
            ->get(route('notifications.dropdown'))
            ->assertOk()
            ->assertJsonFragment(['count' => 1]);
    }

    private function seedPortalUsers(): array
    {
        $platformOwner = User::create([
            'name' => 'Platform Owner',
            'email' => 'platform.notifications@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_PLATFORM_OWNER,
            'is_enable_login' => 1,
            'created_by' => 0,
            'lang' => 'en',
        ]);

        $tenantOwner = User::create([
            'name' => 'Tenant Owner',
            'email' => 'tenant.notifications@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_SUPER_ADMIN,
            'is_enable_login' => 1,
            'created_by' => 0,
            'lang' => 'en',
        ]);

        $tenant = Tenant::create([
            'name' => 'Notice Tenant',
            'slug' => 'notice-tenant',
            'status' => 'active',
            'lifecycle_status' => 'trial_active',
            'owner_user_id' => $tenantOwner->id,
            'trial_starts_at' => now()->subDays(3),
            'trial_ends_at' => now()->addDays(3),
        ]);

        $studio = Studio::create([
            'name' => 'Studio One',
            'created_by' => $tenantOwner->id,
            'tenant_id' => $tenant->id,
        ]);

        $tenantOwner->forceFill([
            'tenant_id' => $tenant->id,
            'studio_id' => $studio->id,
        ])->save();

        $studioAdmin = User::create([
            'name' => 'Studio Admin',
            'email' => 'studio.notifications@example.com',
            'password' => Hash::make('1234'),
            'parent' => $tenantOwner->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $tenantOwner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $employee = User::create([
            'name' => 'Employee',
            'email' => 'employee.notifications@example.com',
            'password' => Hash::make('1234'),
            'parent' => $studioAdmin->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $tenantOwner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        return [$platformOwner, $tenantOwner, $studioAdmin, $employee, $tenant, $studio];
    }
}
