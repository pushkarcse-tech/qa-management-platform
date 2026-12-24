<?php

namespace App\Enums;

enum GlobalBypassPermission: string
{
    case USER_MANAGE = 'user.manage';
    case USER_INVITE = 'user.invite';
    case ROLE_MANAGE = 'role.manage';
    case WORKFLOW_MANAGE = 'workflow.manage';
    case PROJECT_CREATE = 'project.create';
    case PROJECT_ARCHIVE = 'project.archive';
    case AUDIT_VIEW = 'audit.view';
    case PROJECT_MEMBER_MANAGE = 'project.member.manage';

    /**
     * Exact D-05 allowlist of global permissions where Super Admin may bypass project membership.
     *
     * Note: `project.member.manage` must NEVER grant access to project tickets,
     * attachments, releases, or private chat history.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $permission): string => $permission->value, self::cases());
    }

    public static function allows(string $permission): bool
    {
        return self::tryFrom($permission) !== null;
    }
}
