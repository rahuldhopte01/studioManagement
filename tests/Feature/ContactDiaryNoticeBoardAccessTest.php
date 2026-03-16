<?php

namespace Tests\Feature;

use App\Models\ContactDiary;
use App\Models\NoticeBoard;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ContactDiaryNoticeBoardAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_contact_diary_and_notice_board_for_selected_studios(): void
    {
        [$superAdmin, $studioA, $studioB] = $this->seedUsersAndPermissions();

        $this->actingAs($superAdmin)->post(route('admin.contact-diary.store'), [
            'name' => 'Sarah Lee',
            'email' => 'sarah@example.com',
            'phone' => '1234567890',
            'subject' => 'Billing question',
            'notes' => 'Follow up with finance.',
            'studio_ids' => [$studioA->id, $studioB->id],
        ])->assertRedirect(route('admin.contact-diary.index'));

        $this->actingAs($superAdmin)->post(route('admin.notice-board.store'), [
            'title' => 'Studio update',
            'description' => 'Quarterly team meeting on Friday.',
            'publish_date' => now()->toDateString(),
            'studio_ids' => [$studioA->id],
        ])->assertRedirect(route('admin.notice-board.index'));

        $this->assertDatabaseHas('contact_diaries', [
            'name' => 'Sarah Lee',
            'email' => 'sarah@example.com',
        ]);
        $this->assertDatabaseCount('contact_diary_studio', 2);
        $this->assertDatabaseHas('notice_boards', [
            'title' => 'Studio update',
        ]);
        $this->assertDatabaseCount('notice_board_studio', 1);
    }

    public function test_studio_admin_sees_only_targeted_items_and_cannot_manage_them(): void
    {
        [$superAdmin, $studioA, $studioB, $studioAdmin] = $this->seedUsersAndPermissions();
        [$visibleContact, $hiddenContact, $visibleNotice, $hiddenNotice] = $this->seedTargetedRecords($superAdmin, $studioA, $studioB);

        $contactResponse = $this->actingAs($studioAdmin)->get(route('admin.contact-diary.index'));
        $contactResponse->assertOk();
        $contactResponse->assertSee($visibleContact->name);
        $contactResponse->assertDontSee($hiddenContact->name);
        $contactResponse->assertDontSee(route('admin.contact-diary.create'), false);

        $noticeResponse = $this->actingAs($studioAdmin)->get(route('admin.notice-board.index'));
        $noticeResponse->assertOk();
        $noticeResponse->assertSee($visibleNotice->title);
        $noticeResponse->assertDontSee($hiddenNotice->title);
        $noticeResponse->assertDontSee(route('admin.notice-board.create'), false);

        $this->actingAs($studioAdmin)
            ->from(route('admin.contact-diary.index'))
            ->get(route('admin.contact-diary.create'))
            ->assertRedirect(route('admin.contact-diary.index'));

        $this->actingAs($studioAdmin)
            ->from(route('admin.notice-board.index'))
            ->get(route('admin.notice-board.create'))
            ->assertRedirect(route('admin.notice-board.index'));
    }

    public function test_employee_can_only_view_targeted_notice_boards(): void
    {
        [$superAdmin, $studioA, $studioB, $studioAdmin, $employee] = $this->seedUsersAndPermissions();
        [$visibleContact, $hiddenContact, $visibleNotice, $hiddenNotice] = $this->seedTargetedRecords($superAdmin, $studioA, $studioB);

        $this->actingAs($employee)
            ->from(route('home'))
            ->get(route('admin.contact-diary.index'))
            ->assertRedirect(route('home'));

        $noticeResponse = $this->actingAs($employee)->get(route('admin.notice-board.index'));
        $noticeResponse->assertOk();
        $noticeResponse->assertSee($visibleNotice->title);
        $noticeResponse->assertDontSee($hiddenNotice->title);
        $noticeResponse->assertDontSee(route('admin.notice-board.create'), false);
    }

    private function seedUsersAndPermissions(): array
    {
        $studioA = Studio::create([
            'name' => 'Studio A',
            'created_by' => 1,
        ]);

        $studioB = Studio::create([
            'name' => 'Studio B',
            'created_by' => 1,
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_SUPER_ADMIN,
            'is_enable_login' => 1,
            'created_by' => 0,
            'studio_id' => $studioA->id,
            'lang' => 'en',
        ]);

        $studioAdmin = User::create([
            'name' => 'Studio Admin',
            'email' => 'studioadmin@example.com',
            'password' => Hash::make('1234'),
            'parent' => $superAdmin->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioA->id,
            'lang' => 'en',
        ]);

        $employee = User::create([
            'name' => 'Employee',
            'email' => 'employee@example.com',
            'password' => Hash::make('1234'),
            'parent' => $superAdmin->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioA->id,
            'lang' => 'en',
        ]);

        $this->assignPermissions($superAdmin, [
            'contact-diary manage',
            'contact-diary create',
            'contact-diary show',
            'contact-diary edit',
            'contact-diary delete',
            'notice-board manage',
            'notice-board create',
            'notice-board show',
            'notice-board edit',
            'notice-board delete',
        ]);

        $this->assignPermissions($studioAdmin, [
            'contact-diary manage',
            'contact-diary show',
            'notice-board manage',
            'notice-board show',
        ]);

        $this->assignPermissions($employee, [
            'notice-board manage',
            'notice-board show',
        ]);

        return [$superAdmin, $studioA, $studioB, $studioAdmin, $employee];
    }

    private function seedTargetedRecords(User $superAdmin, Studio $studioA, Studio $studioB): array
    {
        $visibleContact = ContactDiary::create([
            'name' => 'Visible Contact',
            'email' => 'visible@example.com',
            'phone' => '1111111111',
            'subject' => 'Visible subject',
            'notes' => 'Visible notes',
            'created_by' => $superAdmin->id,
        ]);
        $visibleContact->studios()->sync([$studioA->id]);

        $hiddenContact = ContactDiary::create([
            'name' => 'Hidden Contact',
            'email' => 'hidden@example.com',
            'phone' => '2222222222',
            'subject' => 'Hidden subject',
            'notes' => 'Hidden notes',
            'created_by' => $superAdmin->id,
        ]);
        $hiddenContact->studios()->sync([$studioB->id]);

        $visibleNotice = NoticeBoard::create([
            'title' => 'Visible Notice',
            'description' => 'Visible description',
            'publish_date' => now()->toDateString(),
            'created_by' => $superAdmin->id,
        ]);
        $visibleNotice->studios()->sync([$studioA->id]);

        $hiddenNotice = NoticeBoard::create([
            'title' => 'Hidden Notice',
            'description' => 'Hidden description',
            'publish_date' => now()->toDateString(),
            'created_by' => $superAdmin->id,
        ]);
        $hiddenNotice->studios()->sync([$studioB->id]);

        return [$visibleContact, $hiddenContact, $visibleNotice, $hiddenNotice];
    }

    private function assignPermissions(User $user, array $permissions): void
    {
        $role = Role::firstOrCreate(
            ['name' => $user->type],
            ['created_by' => $user->rootOwnerId()]
        );

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(
                ['name' => $permissionName],
                [
                    'guard_name' => 'web',
                    'module' => 'General',
                    'created_by' => 0,
                ]
            );

            if (!$role->hasPermission($permissionName)) {
                $role->givePermission($permission);
            }
        }

        if (!$user->hasRole($role->name)) {
            $user->addRole($role);
        }
    }
}
