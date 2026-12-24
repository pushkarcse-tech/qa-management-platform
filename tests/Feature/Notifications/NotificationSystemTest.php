<?php

namespace Tests\Feature\Notifications;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\Tickets\CreateTicket;
use App\Enums\DefaultRole;
use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Chat\ProjectChatService;
use App\Services\Notifications\QaNotificationService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotificationSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $tester;

    private User $outsider;

    private User $inactive;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $scope = app(PermissionScopeService::class);
        $this->admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($this->admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->project = app(CreateProject::class)->handle($this->admin, ['name' => 'Alpha', 'code' => 'ALP']);

        $mgrRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $this->manager = User::factory()->create(['is_active' => true]);
        $this->tester = User::factory()->create(['is_active' => true]);
        $this->outsider = User::factory()->create(['is_active' => true]);
        $this->inactive = User::factory()->inactive()->create();

        app(AddProjectMember::class)->handle($this->admin, $this->project, $this->manager, [$mgrRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->project, $this->tester, [$testerRole->id]);
    }

    public function test_deduplication_recipient_scoping_and_mark_read_isolation(): void
    {
        $service = app(QaNotificationService::class);

        // Duplicate dedupe_key inserts only ONCE
        $service->notifyUser($this->project, $this->manager, $this->tester, 'test.event', 'Hello', 'World', '/home', 'dup-key-1', PermissionKey::TICKET_APPROVE);
        $service->notifyUser($this->project, $this->manager, $this->tester, 'test.event', 'Hello', 'World', '/home', 'dup-key-1', PermissionKey::TICKET_APPROVE);
        $this->assertSame(1, $service->unreadCountFor($this->manager));

        // Never notifies self, inactive users, or non-members
        $service->notifyUser($this->project, $this->tester, $this->tester, 'self', 'Self', 'No', '/home', 'self-1');
        $service->notifyUser($this->project, $this->inactive, $this->tester, 'inactive', 'Inactive', 'No', '/home', 'inactive-1');
        $service->notifyUser($this->project, $this->outsider, $this->tester, 'outsider', 'Outsider', 'No', '/home', 'outsider-1');

        $this->assertSame(0, $service->unreadCountFor($this->tester));
        $this->assertSame(0, $service->unreadCountFor($this->inactive));
        $this->assertSame(0, $service->unreadCountFor($this->outsider));

        // Cross-user markRead does NOT affect manager's notification
        $notifId = (string) DB::table('notifications')->where('notifiable_id', $this->manager->id)->value('id');
        $this->assertFalse($service->markRead($this->tester, $notifId));
        $this->assertSame(1, $service->unreadCountFor($this->manager));

        // Owner markRead and markAllRead succeed
        $this->assertTrue($service->markRead($this->manager, $notifId));
        $this->assertSame(0, $service->unreadCountFor($this->manager));

        $service->notifyUser($this->project, $this->manager, $this->tester, 'ev2', 'Second', 'Msg', '/home', 'k2');
        $service->notifyUser($this->project, $this->manager, $this->tester, 'ev3', 'Third', 'Msg', '/home', 'k3');
        $this->assertSame(2, $service->unreadCountFor($this->manager));
        $this->assertSame(2, $service->markAllRead($this->manager));
        $this->assertSame(0, $service->unreadCountFor($this->manager));

        // Inbox page renders cleanly
        $this->actingAs($this->manager)->get(route('notifications.index'))->assertOk()->assertSee('Your Notifications');
    }

    public function test_chat_notifications_do_not_leak_message_body_and_ticket_creation_notifies_managers(): void
    {
        app(ProjectChatService::class)->sendMessage($this->tester, $this->project, 'SUPER SECRET CHAT TEXT');

        $chatNotif = DB::table('notifications')->where('notifiable_id', $this->manager->id)->first();
        $this->assertNotNull($chatNotif);
        $this->assertStringNotContainsString('SUPER SECRET CHAT TEXT', $chatNotif->data);

        app(CreateTicket::class)->handle($this->tester, $this->project, [
            'title' => 'Checkout bug',
            'description' => 'Steps',
            'severity_id' => $this->project->severities()->first()->id,
            'priority_id' => $this->project->priorities()->first()->id,
        ]);

        // Manager receives review notification; raising tester does NOT
        $this->assertSame(2, app(QaNotificationService::class)->unreadCountFor($this->manager));
        $this->assertSame(0, app(QaNotificationService::class)->unreadCountFor($this->tester));
    }
}
