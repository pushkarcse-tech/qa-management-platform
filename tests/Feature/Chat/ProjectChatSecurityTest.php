<?php

namespace Tests\Feature\Chat;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\Projects\RemoveProjectMember;
use App\Actions\Tickets\CreateTicket;
use App\Enums\DefaultRole;
use App\Livewire\Chat\ProjectChat;
use App\Models\ChatGroupMember;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Chat\ProjectChatService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectChatSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $tester;

    private User $outsider;

    private Project $projectA;

    private Project $projectB;

    private Role $testerRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $scope = app(PermissionScopeService::class);
        $this->admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($this->admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->projectA = app(CreateProject::class)->handle($this->admin, ['name' => 'Alpha', 'code' => 'ALP']);
        $this->projectB = app(CreateProject::class)->handle($this->admin, ['name' => 'Beta', 'code' => 'BET']);

        $managerRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $this->testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $this->manager = User::factory()->create(['is_active' => true]);
        $this->tester = User::factory()->create(['is_active' => true]);
        $this->outsider = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->manager, [$managerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->tester, [$this->testerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectB, $this->outsider, [$this->testerRole->id]);
    }

    public function test_active_member_chat_unread_cursor_xss_and_ticket_ref_isolation(): void
    {
        $chat = app(ProjectChatService::class);

        $ticketA = app(CreateTicket::class)->handle($this->tester, $this->projectA, [
            'title' => 'Alpha bug',
            'description' => 'Steps',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);

        $ticketB = app(CreateTicket::class)->handle($this->outsider, $this->projectB, [
            'title' => 'Beta bug',
            'description' => 'Steps',
            'severity_id' => $this->projectB->severities()->first()->id,
            'priority_id' => $this->projectB->priorities()->first()->id,
        ]);

        // Cross-project ticket ref rejected
        try {
            $chat->sendMessage($this->manager, $this->projectA, 'Bad ref', $ticketB->id);
            $this->fail('Expected ValidationException on cross-project ticket reference.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Send message with same-project ticket ref + XSS payload
        $msg = $chat->sendMessage($this->manager, $this->projectA, '<script>alert(1)</script> Check this', $ticketA->id);
        $this->assertSame(1, $chat->unreadCountFor($this->tester, $this->projectA));

        $this->actingAs($this->tester)
            ->get(route('projects.chat', $this->projectA))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('#'.$ticketA->code);

        // Rendering marked read up to latest
        $this->assertSame(0, $chat->unreadCountFor($this->tester, $this->projectA));

        // Message retention: cannot delete
        $this->expectException(LogicException::class);
        $msg->delete();
    }

    public function test_non_member_and_super_admin_denied_chat_access(): void
    {
        $chat = app(ProjectChatService::class);

        $this->actingAs($this->outsider)->get(route('projects.chat', $this->projectA))->assertForbidden();
        $this->actingAs($this->admin)->get(route('projects.chat', $this->projectA))->assertForbidden();

        try {
            $chat->messagesFor($this->admin, $this->projectA);
            $this->fail('Expected AuthorizationException when Super Admin reads project chat.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $this->expectException(AuthorizationException::class);
        $chat->sendMessage($this->outsider, $this->projectA, 'Intrusion');
    }

    public function test_removed_member_loses_all_history_and_readded_member_sees_only_post_rejoin_messages(): void
    {
        $chat = app(ProjectChatService::class);

        // Period 1: tester sees message 1
        $chat->sendMessage($this->manager, $this->projectA, 'Before removal secret');
        $this->assertCount(1, $chat->messagesFor($this->tester, $this->projectA));

        // Remove tester from project -> IMMEDIATE loss of chat history & future messages
        $membership = $this->projectA->members()->where('user_id', $this->tester->id)->firstOrFail();
        app(RemoveProjectMember::class)->handle($this->admin, $this->projectA, $membership);

        $this->actingAs($this->tester)->get(route('projects.chat', $this->projectA))->assertForbidden();

        try {
            $chat->messagesFor($this->tester, $this->projectA);
            $this->fail('Expected AuthorizationException for removed member reading chat history.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Message sent while tester is removed (same second!)
        $chat->sendMessage($this->manager, $this->projectA, 'Sent while removed secret');

        // Re-add tester -> NEW membership period (D-14b)
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->tester, [$this->testerRole->id]);

        // Two distinct membership periods preserved in DB
        $this->assertSame(2, ChatGroupMember::query()->where('user_id', $this->tester->id)->count());

        // MUST see ZERO pre-rejoin messages, even in the same wall-clock second!
        $this->assertCount(0, $chat->messagesFor($this->tester, $this->projectA));
        $this->assertSame(0, $chat->unreadCountFor($this->tester, $this->projectA));

        // New message after rejoin IS visible
        $chat->sendMessage($this->manager, $this->projectA, 'Welcome back after rejoin');
        $visible = $chat->messagesFor($this->tester, $this->projectA);
        $this->assertCount(1, $visible);
        $this->assertSame('Welcome back after rejoin', $visible->first()->body);
        $this->assertSame(1, $chat->unreadCountFor($this->tester, $this->projectA));

        // Livewire poll never leaks pre-rejoin secrets
        Livewire::actingAs($this->tester)
            ->test(ProjectChat::class, ['project' => $this->projectA])
            ->call('pollMessages')
            ->assertSee('Welcome back after rejoin')
            ->assertDontSee('Before removal secret')
            ->assertDontSee('Sent while removed secret');
    }
}
