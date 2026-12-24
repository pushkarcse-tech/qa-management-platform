<?php

namespace App\Livewire\Chat;

use App\Enums\PermissionKey;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Chat\ProjectChatService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ProjectChat extends Component
{
    public Project $project;

    public string $body = '';

    public string $ticketId = '';

    public int $lastLoadedMessageId = 0;

    public ?string $errorMessage = null;

    public function mount(Project $project, ProjectChatService $chatService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_if($chatService->activeMembership($actor, $project) === null, 403);

        $this->project = $project;
    }

    public function pollMessages(ProjectChatService $chatService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_if($chatService->activeMembership($actor, $this->project) === null, 403);

        $latest = $chatService->messagesFor($actor, $this->project, $this->lastLoadedMessageId)->last();
        if ($latest !== null) {
            $this->lastLoadedMessageId = (int) $latest->getKey();
            $chatService->markReadUpTo($actor, $this->project, $this->lastLoadedMessageId);
        }
    }

    public function send(ProjectChatService $chatService): void
    {
        $this->errorMessage = null;
        $this->resetErrorBag();

        /** @var User $actor */
        $actor = Auth::user();
        abort_if($chatService->activeMembership($actor, $this->project) === null, 403);

        try {
            $message = $chatService->sendMessage(
                user: $actor,
                project: $this->project,
                body: $this->body,
                ticketId: $this->ticketId !== '' ? (int) $this->ticketId : null,
            );

            $this->body = '';
            $this->ticketId = '';
            $this->lastLoadedMessageId = max($this->lastLoadedMessageId, (int) $message->getKey());
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function render(ProjectChatService $chatService, PermissionScopeService $scopeService): View
    {
        /** @var User $actor */
        $actor = Auth::user();
        $membership = $chatService->activeMembership($actor, $this->project);
        abort_if($membership === null, 403);

        $messages = $chatService->messagesFor($actor, $this->project);
        if ($messages->isNotEmpty()) {
            $maxId = (int) $messages->last()->getKey();
            $this->lastLoadedMessageId = max($this->lastLoadedMessageId, $maxId);
            $chatService->markReadUpTo($actor, $this->project, $maxId);
        }

        $canSend = ! $this->project->isArchived()
            && $scopeService->hasActiveProjectPermission($actor, $this->project, PermissionKey::GROUP_MESSAGE);

        $canViewTickets = $scopeService->hasActiveProjectPermission($actor, $this->project, PermissionKey::TICKET_VIEW);

        $projectTickets = $canViewTickets
            ? Ticket::query()
                ->where('project_id', $this->project->getKey())
                ->orderByDesc('id')
                ->limit(30)
                ->get(['id', 'code', 'title'])
            : collect();

        return view('livewire.chat.project-chat', [
            'messages' => $messages,
            'membership' => $membership,
            'canSend' => $canSend,
            'canViewTickets' => $canViewTickets,
            'projectTickets' => $projectTickets,
        ]);
    }
}
