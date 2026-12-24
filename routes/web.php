<?php

use App\Http\Controllers\InvitationAcceptanceController;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\Authorization\PermissionScopeService;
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
    Route::get('/home', function (PermissionScopeService $scopeService) {
        /** @var User $user */
        $user = Auth::user();
        $canViewUsers = $user->can('viewAny', User::class);
        $canManageRoles = $scopeService->hasGlobalPermission($user, 'role.manage');
        $canViewAudit = $scopeService->hasGlobalPermission($user, 'audit.view');

        return view('home', [
            'user' => $user,
            'globalRoles' => $scopeService->globalRolesFor($user),
            'canViewUsers' => $canViewUsers,
            'canManageRoles' => $canManageRoles,
            'canViewAudit' => $canViewAudit,
            'activeUsersCount' => $canViewUsers ? User::query()->where('is_active', true)->count() : null,
            'pendingInvitationsCount' => $canViewUsers ? UserInvitation::query()->pending()->count() : null,
            'recentAuditLogs' => $canViewAudit
                ? AuditLog::query()->with('actor')->orderByDesc('created_at')->orderByDesc('id')->limit(6)->get()
                : collect(),
        ]);
    })->name('home');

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
