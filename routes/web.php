<?php

use App\Enums\PermissionKey;
use App\Enums\TestCaseStatus;
use App\Enums\TestExecutionReviewStatus;
use App\Enums\TicketReviewStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\AnalyticsExportController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\InvitationAcceptanceController;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Release;
use App\Models\TestCase;
use App\Models\TestExecution;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Chat\ProjectChatService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('home')
        : redirect()->route('login');
})->name('root');

// Invitation acceptance (single-use, hashed, 72h expiry; rate-limited).
Route::middleware(['guest', 'throttle:10,1'])->group(function (): void {
    Route::get('/invitations/accept/{token}', [InvitationAcceptanceController::class, 'show'])
        ->where('token', '[A-Za-z0-9]+')
        ->name('invitations.accept.show');

    Route::post('/invitations/accept/{token}', [InvitationAcceptanceController::class, 'store'])
        ->where('token', '[A-Za-z0-9]+')
        ->name('invitations.accept.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/home', function (PermissionScopeService $scopeService, ProjectChatService $chatService) {
        /** @var User $user */
        $user = Auth::user();
        $canViewUsers = $user->can('viewAny', User::class);
        $canManageRoles = $scopeService->hasGlobalPermission($user, 'role.manage');
        $canViewAudit = $scopeService->hasGlobalPermission($user, 'audit.view');

        $memberProjects = Project::query()
            ->active()
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->getKey())->where('status', ProjectMember::STATUS_ACTIVE))
            ->get();

        $managerProjectIds = $memberProjects
            ->filter(fn (Project $p): bool => $scopeService->hasActiveProjectPermission($user, $p, PermissionKey::TICKET_APPROVE)
                || $scopeService->hasActiveProjectPermission($user, $p, PermissionKey::TEST_EXECUTION_REVIEW))
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $testerProjectIds = $memberProjects
            ->filter(fn (Project $p): bool => $scopeService->hasActiveProjectPermission($user, $p, PermissionKey::TEST_EXECUTION_CREATE))
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $unreadChats = 0;
        foreach ($memberProjects as $proj) {
            $unreadChats += $chatService->unreadCountFor($user, $proj);
        }

        $managerStats = null;
        if ($managerProjectIds !== []) {
            $managerStats = [
                'ticketsPendingReview' => Ticket::query()->whereIn('project_id', $managerProjectIds)->where('review_status', TicketReviewStatus::PENDING_REVIEW->value)->count(),
                'ticketsClarification' => Ticket::query()->whereIn('project_id', $managerProjectIds)->where('review_status', TicketReviewStatus::NEEDS_CLARIFICATION->value)->count(),
                'pendingExecutionReviews' => TestExecution::query()->whereIn('project_id', $managerProjectIds)->where('review_status', TestExecutionReviewStatus::PENDING->value)->count(),
                'unassignedCases' => TestCase::query()->whereIn('project_id', $managerProjectIds)->whereNull('assigned_tester_id')->count(),
                'retestsRequested' => TestExecution::query()->whereIn('project_id', $managerProjectIds)->where('review_status', TestExecutionReviewStatus::RETEST_REQUESTED->value)->count(),
                'readyToClose' => Ticket::query()
                    ->whereIn('project_id', $managerProjectIds)
                    ->where('review_status', TicketReviewStatus::APPROVED->value)
                    ->whereNotIn('status', [TicketStatus::CLOSED->value, TicketStatus::CLOSED_INVALID->value])
                    ->whereHas('testCases')
                    ->whereDoesntHave('testCases', fn ($q) => $q->where('status', '!=', TestCaseStatus::ACCEPTED->value))
                    ->count(),
            ];
        }

        $testerStats = null;
        if ($testerProjectIds !== []) {
            $myCasesBase = TestCase::query()->whereIn('project_id', $testerProjectIds)->where('assigned_tester_id', $user->getKey());

            $testerStats = [
                'assignedTickets' => Ticket::query()->whereIn('project_id', $testerProjectIds)->where('current_assignee_id', $user->getKey())->whereNotIn('status', [TicketStatus::CLOSED->value, TicketStatus::CLOSED_INVALID->value])->count(),
                'assignedCases' => (clone $myCasesBase)->count(),
                'pendingExecutions' => (clone $myCasesBase)->whereIn('status', [TestCaseStatus::ASSIGNED->value, TestCaseStatus::READY->value])->count(),
                'retestsRequested' => TestExecution::query()
                    ->whereIn('project_id', $testerProjectIds)
                    ->where('executed_by', $user->getKey())
                    ->where('review_status', TestExecutionReviewStatus::RETEST_REQUESTED->value)
                    ->count(),
                'clarificationTickets' => Ticket::query()->whereIn('project_id', $testerProjectIds)->where('raised_by', $user->getKey())->where('review_status', TicketReviewStatus::NEEDS_CLARIFICATION->value)->count(),
            ];
        }

        return view('home', [
            'user' => $user,
            'globalRoles' => $scopeService->globalRolesFor($user),
            'canViewUsers' => $canViewUsers,
            'canManageRoles' => $canManageRoles,
            'canViewAudit' => $canViewAudit,
            'activeUsersCount' => $canViewUsers ? User::query()->where('is_active', true)->count() : null,
            'pendingInvitationsCount' => $canViewUsers ? UserInvitation::query()->pending()->count() : null,
            'memberProjectsCount' => $memberProjects->count(),
            'unreadChats' => $unreadChats,
            'managerStats' => $managerStats,
            'testerStats' => $testerStats,
            'recentAuditLogs' => $canViewAudit
                ? AuditLog::query()->with('actor')->orderByDesc('created_at')->orderByDesc('id')->limit(6)->get()
                : collect(),
        ]);
    })->name('home');

    Route::prefix('projects')->name('projects.')->group(function (): void {
        Route::view('/', 'projects.index')
            ->can('viewAny', Project::class)
            ->name('index');

        Route::view('/create', 'projects.create')
            ->middleware('global.permission:project.create')
            ->name('create');

        Route::get('/{project}', function (Project $project, PermissionScopeService $scopeService) {
            /** @var User $user */
            $user = Auth::user();
            $project->load(['modules', 'severities', 'priorities', 'environments']);

            return view('projects.show', [
                'project' => $project,
                'memberCount' => $project->activeMembers()->count(),
                'myRoles' => $scopeService->projectRolesFor($user, (int) $project->getKey()),
                'canUpdate' => $user->can('update', $project),
                'canManageMembers' => $user->can('manageMembers', $project),
                'canArchive' => $user->can('archive', $project),
            ]);
        })->whereNumber('project')->can('view', 'project')->name('show');

        Route::get('/{project}/settings', fn (Project $project) => view('projects.settings', ['project' => $project]))
            ->whereNumber('project')
            ->can('update', 'project')
            ->name('settings');

        Route::get('/{project}/members', fn (Project $project) => view('projects.members', ['project' => $project]))
            ->whereNumber('project')
            ->can('manageMembers', 'project')
            ->name('members');

        Route::get('/{project}/testing', fn (Project $project) => view('projects.testing', ['project' => $project]))
            ->whereNumber('project')
            ->name('testing.overview');

        Route::get('/{project}/chat', fn (Project $project) => view('chat.show', ['project' => $project]))
            ->whereNumber('project')
            ->name('chat');

        Route::get('/{project}/attachments', fn (Project $project) => view('projects.attachments', ['project' => $project]))
            ->whereNumber('project')
            ->can('view', 'project')
            ->name('attachments');

        Route::prefix('/{project}/releases')->name('releases.')->scopeBindings()->group(function (): void {
            Route::get('/', fn (Project $project) => view('releases.index', ['project' => $project]))
                ->whereNumber('project')
                ->can('viewAny', [Release::class, 'project'])
                ->name('index');

            Route::get('/create', fn (Project $project) => view('releases.create', ['project' => $project]))
                ->whereNumber('project')
                ->can('create', [Release::class, 'project'])
                ->name('create');

            Route::get('/{release}', fn (Project $project, Release $release) => view('releases.show', ['project' => $project, 'release' => $release]))
                ->whereNumber(['project', 'release'])
                ->can('view', 'release')
                ->name('show');

            Route::get('/{release}/edit', fn (Project $project, Release $release) => view('releases.edit', ['project' => $project, 'release' => $release]))
                ->whereNumber(['project', 'release'])
                ->can('update', 'release')
                ->name('edit');
        });

        Route::prefix('/{project}/tickets')->name('tickets.')->scopeBindings()->group(function (): void {
            Route::get('/', fn (Project $project) => view('tickets.index', ['project' => $project]))
                ->whereNumber('project')
                ->can('viewAny', [Ticket::class, 'project'])
                ->name('index');

            Route::get('/create', fn (Project $project) => view('tickets.create', ['project' => $project]))
                ->whereNumber('project')
                ->can('create', [Ticket::class, 'project'])
                ->name('create');

            Route::get('/{ticket}', fn (Project $project, Ticket $ticket) => view('tickets.show', ['project' => $project, 'ticket' => $ticket]))
                ->whereNumber(['project', 'ticket'])
                ->can('view', 'ticket')
                ->name('show');

            Route::get('/{ticket}/edit', fn (Project $project, Ticket $ticket) => view('tickets.edit', ['project' => $project, 'ticket' => $ticket]))
                ->whereNumber(['project', 'ticket'])
                ->can('update', 'ticket')
                ->name('edit');

            Route::get('/{ticket}/test-cases/create', fn (Project $project, Ticket $ticket) => view('test-cases.create', ['project' => $project, 'ticket' => $ticket]))
                ->whereNumber(['project', 'ticket'])
                ->can('create', [TestCase::class, 'project'])
                ->name('test-cases.create');
        });

        Route::prefix('/{project}/test-cases')->name('test-cases.')->scopeBindings()->group(function (): void {
            Route::get('/{testCase}', fn (Project $project, TestCase $testCase) => view('test-cases.show', ['project' => $project, 'testCase' => $testCase]))
                ->whereNumber(['project', 'testCase'])
                ->can('view', 'testCase')
                ->name('show');

            Route::get('/{testCase}/edit', fn (Project $project, TestCase $testCase) => view('test-cases.edit', ['project' => $project, 'testCase' => $testCase]))
                ->whereNumber(['project', 'testCase'])
                ->can('update', 'testCase')
                ->name('edit');
        });
    });

    Route::view('/tickets', 'tickets.all')->name('tickets.index');
    Route::view('/my-test-cases', 'test-cases.mine')->name('test-cases.mine');
    Route::view('/approvals', 'approvals.index')->name('approvals.index');

    Route::get('/chat', function (ProjectChatService $chatService) {
        /** @var User $user */
        $user = Auth::user();
        $projects = Project::query()
            ->whereHas('members', fn ($q) => $q
                ->where('user_id', $user->getKey())
                ->where('status', ProjectMember::STATUS_ACTIVE))
            ->orderBy('name')
            ->get();

        $channels = $projects
            ->filter(fn (Project $p): bool => $chatService->activeMembership($user, $p) !== null)
            ->map(fn (Project $p): array => [
                'project' => $p,
                'unread' => $chatService->unreadCountFor($user, $p),
            ])
            ->values();

        return view('chat.index', ['channels' => $channels]);
    })->name('chat.index');

    Route::view('/notifications', 'notifications.index')->name('notifications.index');
    Route::view('/analytics', 'analytics.index')->name('analytics.index');
    Route::get('/analytics/export/{report}', AnalyticsExportController::class)
        ->whereIn('report', ['tickets', 'executions', 'workload', 'releases'])
        ->name('analytics.export');

    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])
        ->whereNumber('attachment')
        ->name('attachments.download');

    Route::get('/attachments/{attachment}/preview', [AttachmentController::class, 'preview'])
        ->whereNumber('attachment')
        ->name('attachments.preview');

    Route::view('/account/profile', 'account.profile')->name('account.profile');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::view('/users', 'admin.users')
            ->can('viewAny', User::class)
            ->name('users.index');

        Route::view('/roles', 'admin.roles')
            ->middleware('global.permission:role.manage')
            ->name('roles.index');

        Route::view('/audit-logs', 'admin.audit-logs')
            ->middleware('global.permission:audit.view')
            ->name('audit-logs.index');
    });
});
