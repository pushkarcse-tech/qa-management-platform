<?php

namespace App\Enums;

enum DefaultRole: string
{
    case SUPER_ADMIN = 'Super Admin';
    case QA_MANAGER = 'QA Manager';
    case QA_TESTER = 'QA Tester';

    /**
     * Historical role names retained in the database for audit/data preservation only.
     * Excluded from active v1 assignment dropdowns.
     *
     * @var list<string>
     */
    public const array LEGACY_ROLES = [
        'QA Head',
        'Project Manager',
        'Developer',
    ];

    public function isGlobalOnly(): bool
    {
        return $this === self::SUPER_ADMIN;
    }

    /**
     * @return list<string>
     */
    public static function activeNames(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }

    /**
     * @return list<PermissionKey>
     */
    public function defaultPermissions(): array
    {
        return match ($this) {
            // Super Admin holds ONLY global administration permissions — never project content access (D-05).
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
            // QA Manager combines former QA Head + Project Manager (project-scoped only; NO global admin permissions).
            self::QA_MANAGER => [
                PermissionKey::PROJECT_VIEW,
                PermissionKey::PROJECT_UPDATE,
                PermissionKey::TICKET_VIEW,
                PermissionKey::TICKET_CREATE,
                PermissionKey::TICKET_UPDATE,
                PermissionKey::TICKET_APPROVE,
                PermissionKey::TICKET_ASSIGN,
                PermissionKey::TICKET_REVERIFY,
                PermissionKey::TICKET_REASSIGN_REVERIFICATION,
                PermissionKey::TICKET_REOPEN,
                PermissionKey::TICKET_REOPEN_CLOSED,
                PermissionKey::TICKET_CLOSE,
                PermissionKey::TICKET_COMMENT,
                PermissionKey::TICKET_ATTACHMENT_UPLOAD,
                PermissionKey::TICKET_ATTACHMENT_DOWNLOAD,
                PermissionKey::TEST_CASE_VIEW,
                PermissionKey::TEST_CASE_CREATE,
                PermissionKey::TEST_CASE_UPDATE,
                PermissionKey::TEST_CASE_ASSIGN,
                PermissionKey::TEST_EXECUTION_VIEW,
                PermissionKey::TEST_EXECUTION_CREATE,
                PermissionKey::TEST_EXECUTION_REVIEW,
                PermissionKey::APPROVAL_ACT,
                PermissionKey::APPROVAL_DELEGATE,
                PermissionKey::GROUP_VIEW,
                PermissionKey::GROUP_CREATE,
                PermissionKey::GROUP_ADD_MEMBER,
                PermissionKey::GROUP_REMOVE_MEMBER,
                PermissionKey::GROUP_MESSAGE,
                PermissionKey::RELEASE_VIEW,
                PermissionKey::RELEASE_CREATE,
                PermissionKey::RELEASE_EDIT,
                PermissionKey::RELEASE_PUBLISH,
                PermissionKey::DASHBOARD_VIEW,
                PermissionKey::DASHBOARD_EXPORT,
            ],
            // QA Tester raises tickets, views assigned test cases, executes tests, and adds observations.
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
                PermissionKey::TEST_CASE_VIEW,
                PermissionKey::TEST_EXECUTION_VIEW,
                PermissionKey::TEST_EXECUTION_CREATE,
                PermissionKey::GROUP_VIEW,
                PermissionKey::GROUP_MESSAGE,
                PermissionKey::RELEASE_VIEW,
            ],
        };
    }
}
