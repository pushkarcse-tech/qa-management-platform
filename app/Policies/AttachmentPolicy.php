<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Enums\TestExecutionReviewStatus;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\TestExecution;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Attachments\AttachmentService;
use App\Services\Authorization\PermissionScopeService;

/**
 * Attachment authorization strictly requires active project membership + scoped permissions.
 * D-05: Zero global Super Admin bypass for any attachment content!
 */
class AttachmentPolicy
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AttachmentService $attachmentService,
    ) {}

    public function view(User $user, Attachment $attachment): bool
    {
        if ($attachment->isArchived()) {
            return false;
        }

        $resolved = $this->attachmentService->resolveOwner($attachment);
        if ($resolved === null) {
            return false;
        }

        return $this->canViewOwner($user, $resolved['project'], $attachment->attachable_type, $resolved['model']);
    }

    public function download(User $user, Attachment $attachment): bool
    {
        return $this->view($user, $attachment);
    }

    public function preview(User $user, Attachment $attachment): bool
    {
        return $attachment->isInlinePreviewable() && $this->view($user, $attachment);
    }

    public function archive(User $user, Attachment $attachment): bool
    {
        if ($attachment->isArchived()) {
            return false;
        }

        $resolved = $this->attachmentService->resolveOwner($attachment);
        if ($resolved === null || $resolved['project']->isArchived()) {
            return false;
        }

        $project = $resolved['project'];
        $owner = $resolved['model'];

        return match ($attachment->attachable_type) {
            Attachment::TYPE_PROJECT => $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::PROJECT_UPDATE),
            Attachment::TYPE_TICKET => $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TICKET_APPROVE)
                || ($owner instanceof Ticket
                    && $owner->status->allowsCoreFieldEdits()
                    && (int) $attachment->uploaded_by === (int) $user->getKey()
                    && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TICKET_ATTACHMENT_UPLOAD)),
            Attachment::TYPE_TEST_EXECUTION => $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_EXECUTION_REVIEW)
                || ($owner instanceof TestExecution
                    && $owner->review_status === TestExecutionReviewStatus::PENDING
                    && (int) $attachment->uploaded_by === (int) $user->getKey()
                    && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_EXECUTION_CREATE)),
            Attachment::TYPE_RELEASE => $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::RELEASE_EDIT),
            default => false,
        };
    }

    public function uploadFor(User $user, Project $project, string $attachableType, object $owner): bool
    {
        if ($project->isArchived()) {
            return false;
        }

        return match ($attachableType) {
            Attachment::TYPE_PROJECT => $owner instanceof Project
                && (int) $owner->getKey() === (int) $project->getKey()
                && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::PROJECT_UPDATE),
            Attachment::TYPE_TICKET => $owner instanceof Ticket
                && (int) $owner->project_id === (int) $project->getKey()
                && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TICKET_ATTACHMENT_UPLOAD),
            Attachment::TYPE_TEST_EXECUTION => $owner instanceof TestExecution
                && (int) $owner->project_id === (int) $project->getKey()
                && (int) $owner->executed_by === (int) $user->getKey()
                && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_EXECUTION_CREATE),
            Attachment::TYPE_RELEASE => (int) ($owner->project_id ?? 0) === (int) $project->getKey()
                && ($this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::RELEASE_EDIT)
                    || $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::RELEASE_CREATE)),
            default => false,
        };
    }

    public function canViewOwner(User $user, Project $project, string $attachableType, object $owner): bool
    {
        return match ($attachableType) {
            Attachment::TYPE_PROJECT => $owner instanceof Project
                && (int) $owner->getKey() === (int) $project->getKey()
                && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::PROJECT_VIEW),
            Attachment::TYPE_TICKET => $owner instanceof Ticket
                && (int) $owner->project_id === (int) $project->getKey()
                && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TICKET_VIEW)
                && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TICKET_ATTACHMENT_DOWNLOAD),
            Attachment::TYPE_TEST_EXECUTION => $owner instanceof TestExecution
                && (int) $owner->project_id === (int) $project->getKey()
                && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_EXECUTION_VIEW)
                && ($this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_EXECUTION_REVIEW)
                    || $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::TEST_CASE_ASSIGN)
                    || (int) $owner->executed_by === (int) $user->getKey()
                    || (int) ($owner->testCase?->assigned_tester_id ?? 0) === (int) $user->getKey()),
            Attachment::TYPE_RELEASE => (int) ($owner->project_id ?? 0) === (int) $project->getKey()
                && $this->scopeService->hasActiveProjectPermission($user, $project, PermissionKey::RELEASE_VIEW),
            default => false,
        };
    }
}
