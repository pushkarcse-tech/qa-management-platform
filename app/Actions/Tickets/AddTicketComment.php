<?php

namespace App\Actions\Tickets;

use App\Enums\PermissionKey;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Content\RichTextSanitizer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class AddTicketComment
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
        private readonly RichTextSanitizer $sanitizer,
    ) {}

    public function handle(User $actor, Ticket $ticket, string $body): TicketComment
    {
        if ($ticket->project->isArchived() || ! $this->scopeService->hasActiveProjectPermission($actor, $ticket->project, PermissionKey::TICKET_COMMENT)) {
            throw new AuthorizationException('You are not authorized to comment on this ticket.');
        }

        $cleanBody = $this->sanitizer->sanitize($body);

        $validated = Validator::make(['body' => $cleanBody], [
            'body' => ['required', 'string', 'max:10000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $ticket, $validated): TicketComment {
            $comment = TicketComment::query()->create([
                'ticket_id' => $ticket->getKey(),
                'user_id' => $actor->getKey(),
                'body' => $validated['body'],
            ]);

            $this->auditLogger->log(
                action: 'ticket.comment_added',
                subject: $ticket,
                newValues: ['comment_id' => $comment->getKey()],
                actor: $actor,
            );

            return $comment;
        });
    }
}
