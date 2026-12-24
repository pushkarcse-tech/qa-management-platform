<?php

namespace App\Enums;

enum PermissionKey: string
{
    // Global administration (exact 8 D-05 bypass keys)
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

    // Project-scoped permissions
    case PROJECT_VIEW = 'project.view';
    case PROJECT_UPDATE = 'project.update';

    case TICKET_VIEW = 'ticket.view';
    case TICKET_CREATE = 'ticket.create';
    case TICKET_UPDATE = 'ticket.update';
    case TICKET_APPROVE = 'ticket.approve';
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

    // Test Case Management (Phase B)
    case TEST_CASE_VIEW = 'test_case.view';
    case TEST_CASE_CREATE = 'test_case.create';
    case TEST_CASE_UPDATE = 'test_case.update';
    case TEST_CASE_ASSIGN = 'test_case.assign';

    // Test Execution (Phase C)
    case TEST_EXECUTION_VIEW = 'test_execution.view';
    case TEST_EXECUTION_CREATE = 'test_execution.create';
    case TEST_EXECUTION_REVIEW = 'test_execution.review';

    // Deferred/future module keys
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

    /**
     * Group permissions by functional module for the permission matrix UI.
     *
     * @return array<string, list<self>>
     */
    public static function grouped(): array
    {
        return [
            'Users & Identity (Global)' => [
                self::USER_VIEW,
                self::USER_INVITE,
                self::USER_MANAGE,
                self::USER_DEACTIVATE,
                self::ROLE_MANAGE,
                self::SETTINGS_MANAGE,
                self::AUDIT_VIEW,
            ],
            'Projects & Workflows (Global)' => [
                self::PROJECT_CREATE,
                self::PROJECT_ARCHIVE,
                self::PROJECT_MEMBER_MANAGE,
                self::WORKFLOW_MANAGE,
            ],
            'Projects (Scoped)' => [
                self::PROJECT_VIEW,
                self::PROJECT_UPDATE,
            ],
            'Tickets (Scoped)' => [
                self::TICKET_VIEW,
                self::TICKET_CREATE,
                self::TICKET_UPDATE,
                self::TICKET_APPROVE,
                self::TICKET_ASSIGN,
                self::TICKET_REVERIFY,
                self::TICKET_REASSIGN_REVERIFICATION,
                self::TICKET_REOPEN,
                self::TICKET_REOPEN_CLOSED,
                self::TICKET_CLOSE,
                self::TICKET_COMMENT,
                self::TICKET_ATTACHMENT_UPLOAD,
                self::TICKET_ATTACHMENT_DOWNLOAD,
            ],
            'Test Cases (Scoped)' => [
                self::TEST_CASE_VIEW,
                self::TEST_CASE_CREATE,
                self::TEST_CASE_UPDATE,
                self::TEST_CASE_ASSIGN,
            ],
            'Test Executions (Scoped)' => [
                self::TEST_EXECUTION_VIEW,
                self::TEST_EXECUTION_CREATE,
                self::TEST_EXECUTION_REVIEW,
            ],
            'Approvals (Scoped)' => [
                self::APPROVAL_ACT,
                self::APPROVAL_DELEGATE,
            ],
            'Discussions (Scoped)' => [
                self::GROUP_VIEW,
                self::GROUP_CREATE,
                self::GROUP_ADD_MEMBER,
                self::GROUP_REMOVE_MEMBER,
                self::GROUP_MESSAGE,
            ],
            'Releases (Scoped)' => [
                self::RELEASE_VIEW,
                self::RELEASE_CREATE,
                self::RELEASE_EDIT,
                self::RELEASE_PUBLISH,
            ],
            'Dashboards & Reports (Scoped)' => [
                self::DASHBOARD_VIEW,
                self::DASHBOARD_EXPORT,
            ],
        ];
    }
}
