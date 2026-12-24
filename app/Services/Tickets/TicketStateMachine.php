<?php

namespace App\Services\Tickets;

use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TicketStateMachine
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Transaction-safe sequential ticket number generator per project (never MAX()+1).
     * Must be called inside a DB transaction.
     *
     * @return array{ticket_no: int, code: string}
     */
    public function allocateNextNumber(Project $project): array
    {
        $counter = DB::table('project_ticket_counters')
            ->where('project_id', $project->getKey())
            ->lockForUpdate()
            ->first();

        if ($counter === null) {
            DB::table('project_ticket_counters')->insert([
                'project_id' => $project->getKey(),
                'next_number' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $ticketNo = 1;
        } else {
            $ticketNo = (int) $counter->next_number;
            DB::table('project_ticket_counters')
                ->where('project_id', $project->getKey())
                ->update([
                    'next_number' => $ticketNo + 1,
                    'updated_at' => now(),
                ]);
        }

        return [
            'ticket_no' => $ticketNo,
            'code' => "{$project->code}-{$ticketNo}",
        ];
    }

    /**
     * Execute a validated status transition inside the current or new transaction
     * with a row lock, appending immutable history and writing an audit record.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $metadata
     */
    public function transition(
        Ticket $ticket,
        TicketStatus $target,
        User $actor,
        ?string $comment = null,
        array $attributes = [],
        array $metadata = [],
    ): Ticket {
        return DB::transaction(function () use ($ticket, $target, $actor, $comment, $attributes, $metadata): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            $from = $locked->status;

            if (! $from->canTransitionTo($target)) {
                throw ValidationException::withMessages([
                    'status' => __("Cannot transition ticket from [{$from->label()}] to [{$target->label()}]."),
                ]);
            }

            $locked->forceFill(array_merge($attributes, [
                'status' => $target,
            ]))->save();

            TicketStatusHistory::query()->create([
                'ticket_id' => $locked->getKey(),
                'from_status' => $from->value,
                'to_status' => $target->value,
                'actor_id' => $actor->getKey(),
                'comment' => $comment !== null && trim($comment) !== '' ? trim($comment) : null,
                'metadata' => $metadata !== [] ? $metadata : null,
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'ticket.status_changed',
                subject: $locked,
                oldValues: ['status' => $from->value],
                newValues: [
                    'code' => $locked->code,
                    'project_id' => $locked->project_id,
                    'status' => $target->value,
                    'comment' => $comment !== null && trim($comment) !== '' ? trim($comment) : null,
                ],
                actor: $actor,
            );

            return $locked;
        });
    }
}
