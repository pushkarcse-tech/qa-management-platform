<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGlobalPermission
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
    ) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User && $this->scopeService->hasGlobalPermission($user, $permission),
            403,
        );

        return $next($request);
    }
}
