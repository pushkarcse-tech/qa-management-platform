<?php

namespace App\Enums;

enum DefaultRole: string
{
    case SUPER_ADMIN = 'Super Admin';
    case QA_HEAD = 'QA Head';
    case QA_TESTER = 'QA Tester';
    case DEVELOPER = 'Developer';
    case PROJECT_MANAGER = 'Project Manager';

    public function isGlobalOnly(): bool
    {
        return $this === self::SUPER_ADMIN;
    }

    /**
     * @return list<PermissionKey>
     */
    public function defaultPermissions(): array
    {
        return match ($this) {
            // Super Admin holds ONLY global administration permissions — never project content access.
            self::SUPER_ADMIN => [
                PermissionKey::USER_VIEW,
                PermissionKey::USER_INVITE,
                PermissionKey::USER_MANAGE,
                PermissionKey::USER_DEACTIVATE,
                PermissionKey::ROLE_MANAGE,
                PermissionKey::WORKFLOW_MANAGE,
                PermissionKey::PROJECT_CREATE,
                PermissionKey::PROJECT_ARCHIVE,
                PermissionKey::PROJECT_MEMBER_MANAGE,
                PermissionKey::AUDIT_VIEW,
                PermissionKey::SETTINGS_MANAGE,
            ],
            self::QA_HEAD => [
                PermissionKey::PROJECT_VIEW,
                PermissionKey::TICKET_VIEW,
                PermissionKey::TICKET_CREATE,
                PermissionKey::TICKET_UPDATE,
                PermissionKey::TICKET_REVERIFY,
                PermissionKey::TICKET_REASSIGN_REVERIFICATION,
                PermissionKey::TICKET_REOPEN,
                PermissionKey::TICKET_REOPEN_CLOSED,
                PermissionKey::TICKET_CLOSE,
                PermissionKey::TICKET_COMMENT,
                PermissionKey::TICKET_ATTACHMENT_UPLOAD,
                PermissionKey::TICKET_ATTACHMENT_DOWNLOAD,
                PermissionKey::APPROVAL_ACT,
                PermissionKey::APPROVAL_DELEGATE,
                PermissionKey::GROUP_VIEW,
                PermissionKey::GROUP_CREATE,
                PermissionKey::GROUP_ADD_MEMBER,
                PermissionKey::GROUP_REMOVE_MEMBER,
                PermissionKey::GROUP_MESSAGE,
                PermissionKey::RELEASE_VIEW,
                PermissionKey::DASHBOARD_VIEW,
                PermissionKey::DASHBOARD_EXPORT,
            ],
            self::QA_TESTER => [
                PermissionKey::PROJECT_VIEW,
                PermissionKey::TICKET_VIEW,
                PermissionKey::TICKET_CREATE,
                PermissionKey::TICKET_UPDATE,
                PermissionKey::TICKET_REVERIFY,
                PermissionKey::TICKET_REOPEN,
                PermissionKey::TICKET_COMMENT,
                PermissionKey::TICKET_ATTACHMENT_UPLOAD,
                PermissionKey::TICKET_ATTACHMENT_DOWNLOAD,
                PermissionKey::GROUP_VIEW,
                PermissionKey::GROUP_MESSAGE,
                PermissionKey::RELEASE_VIEW,
            ],
            self::DEVELOPER => [
                PermissionKey::PROJECT_VIEW,
                PermissionKey::TICKET_VIEW,
                PermissionKey::TICKET_PICK,
                PermissionKey::TICKET_ASSIGN,
                PermissionKey::TICKET_MARK_VALID,
                PermissionKey::TICKET_MARK_INVALID,
                PermissionKey::TICKET_RESOLVE,
                PermissionKey::TICKET_COMMENT,
                PermissionKey::TICKET_ATTACHMENT_UPLOAD,
                PermissionKey::TICKET_ATTACHMENT_DOWNLOAD,
                PermissionKey::GROUP_VIEW,
                PermissionKey::GROUP_MESSAGE,
                PermissionKey::RELEASE_VIEW,
                PermissionKey::RELEASE_CREATE,
                PermissionKey::RELEASE_EDIT,
                PermissionKey::RELEASE_PUBLISH,
            ],
            self::PROJECT_MANAGER => [
                PermissionKey::PROJECT_VIEW,
                PermissionKey::TICKET_VIEW,
                PermissionKey::RELEASE_VIEW,
                PermissionKey::DASHBOARD_VIEW,
                PermissionKey::DASHBOARD_EXPORT,
            ],
        };
    }
}
