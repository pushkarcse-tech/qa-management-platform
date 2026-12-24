<?php

namespace App\Enums;

enum PermissionKey: string
{
    // Global administration (D-05 bypass list)
    case USER_MANAGE = 'user.manage';
    case USER_INVITE = 'user.invite';
    case ROLE_MANAGE = 'role.manage';
    case WORKFLOW_MANAGE = 'workflow.manage';
    case PROJECT_CREATE = 'project.create';
    case PROJECT_ARCHIVE = 'project.archive';
    case AUDIT_VIEW = 'audit.view';
    case PROJECT_MEMBER_MANAGE = 'project.member.manage';

    // Additional Phase 1 user/settings permissions
    case USER_VIEW = 'user.view';
    case USER_DEACTIVATE = 'user.deactivate';
    case SETTINGS_MANAGE = 'settings.manage';

    // Project-scoped permissions (enforced in later phases)
    case PROJECT_VIEW = 'project.view';
    case PROJECT_UPDATE = 'project.update';

    case TICKET_VIEW = 'ticket.view';
    case TICKET_CREATE = 'ticket.create';
    case TICKET_UPDATE = 'ticket.update';
    case TICKET_PICK = 'ticket.pick';
    case TICKET_ASSIGN = 'ticket.assign';
    case TICKET_MARK_VALID = 'ticket.mark_valid';
    case TICKET_MARK_INVALID = 'ticket.mark_invalid';
    case TICKET_RESOLVE = 'ticket.resolve';
    case TICKET_REVERIFY = 'ticket.reverify';
    case TICKET_REASSIGN_REVERIFICATION = 'ticket.reassign_reverification';
    case TICKET_REOPEN = 'ticket.reopen';
    case TICKET_REOPEN_CLOSED = 'ticket.reopen_closed';
    case TICKET_CLOSE = 'ticket.close';
    case TICKET_COMMENT = 'ticket.comment';
    case TICKET_ATTACHMENT_UPLOAD = 'ticket.attachment.upload';
    case TICKET_ATTACHMENT_DOWNLOAD = 'ticket.attachment.download';

    case APPROVAL_ACT = 'approval.act';
    case APPROVAL_DELEGATE = 'approval.delegate';

    case GROUP_VIEW = 'group.view';
    case GROUP_CREATE = 'group.create';
    case GROUP_ADD_MEMBER = 'group.add_member';
    case GROUP_REMOVE_MEMBER = 'group.remove_member';
    case GROUP_MESSAGE = 'group.message';

    case RELEASE_VIEW = 'release.view';
    case RELEASE_CREATE = 'release.create';
    case RELEASE_EDIT = 'release.edit';
    case RELEASE_PUBLISH = 'release.publish';

    case DASHBOARD_VIEW = 'dashboard.view';
    case DASHBOARD_EXPORT = 'dashboard.export';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $key): string => $key->value, self::cases());
    }

    /**
     * @return list<string>
     */
    public static function globalOnly(): array
    {
        return [
            self::USER_VIEW->value,
            self::USER_INVITE->value,
            self::USER_MANAGE->value,
            self::USER_DEACTIVATE->value,
            self::ROLE_MANAGE->value,
            self::WORKFLOW_MANAGE->value,
            self::PROJECT_CREATE->value,
            self::PROJECT_ARCHIVE->value,
            self::PROJECT_MEMBER_MANAGE->value,
            self::AUDIT_VIEW->value,
            self::SETTINGS_MANAGE->value,
        ];
    }

    public static function isGlobalOnly(string $permission): bool
    {
        return in_array($permission, self::globalOnly(), true);
    }
}
