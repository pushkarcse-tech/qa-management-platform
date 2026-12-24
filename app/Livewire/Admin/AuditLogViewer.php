<?php

namespace App\Livewire\Admin;

use App\Enums\PermissionKey;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class AuditLogViewer extends Component
{
    use WithPagination;

    public string $actionFilter = '';

    public string $search = '';

    public function mount(PermissionScopeService $scopeService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_unless($scopeService->hasGlobalPermission($actor, PermissionKey::AUDIT_VIEW), 403);
    }

    public function updatingActionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(PermissionScopeService $scopeService): View
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_unless($scopeService->hasGlobalPermission($actor, PermissionKey::AUDIT_VIEW), 403);

        $query = AuditLog::query()->with('actor')->orderByDesc('created_at')->orderByDesc('id');

        if ($this->actionFilter !== '') {
            $query->where('action', $this->actionFilter);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('action', 'like', $term)
                    ->orWhere('request_id', 'like', $term)
                    ->orWhere('ip_address', 'like', $term)
                    ->orWhereHas('actor', fn ($actorQuery) => $actorQuery->where('email', 'like', $term)->orWhere('name', 'like', $term));
            });
        }

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('livewire.admin.audit-log-viewer', [
            'logs' => $query->paginate(25),
            'actions' => $actions,
        ]);
    }
}
