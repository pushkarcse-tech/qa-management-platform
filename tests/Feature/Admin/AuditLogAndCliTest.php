<?php

namespace Tests\Feature\Admin;

use App\Enums\DefaultRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogAndCliTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_audit_log_is_append_only_and_redacts_secrets(): void
    {
        $log = app(AuditLogger::class)->log(
            action: 'test.redaction',
            newValues: [
                'email' => 'user@example.com',
                'password' => 'SuperSecret123',
                'token' => 'PlainTokenXYZ',
                'token_hash' => 'abc123',
                'nested' => ['secret' => 'NestedSecret'],
            ],
        );

        $this->assertSame('user@example.com', $log->new_values['email']);
        $this->assertSame('[REDACTED]', $log->new_values['password']);
        $this->assertSame('[REDACTED]', $log->new_values['token']);
        $this->assertSame('[REDACTED]', $log->new_values['token_hash']);
        $this->assertSame('[REDACTED]', $log->new_values['nested']['secret']);

        try {
            $log->update(['action' => 'tampered']);
            $this->fail('Expected LogicException when modifying an audit log.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_create_super_admin_command_requires_interactive_mode(): void
    {
        $this->artisan('app:create-super-admin --no-interaction')
            ->assertFailed();
    }

    public function test_create_super_admin_command_bootstraps_once_and_guards_duplicates(): void
    {
        $this->artisan('app:create-super-admin')
            ->expectsQuestion('Full name', 'Workspace Owner')
            ->expectsQuestion('Email address', 'owner@example.com')
            ->expectsQuestion('Password (minimum 12 chars, mixed case, letters & numbers)', 'OwnerStrongPass99')
            ->expectsQuestion('Confirm password', 'OwnerStrongPass99')
            ->assertSuccessful();

        $owner = User::query()->where('email', 'owner@example.com')->firstOrFail();
        $this->assertNotNull($owner->email_verified_at);
        $this->assertTrue($owner->is_active);
        $this->assertTrue(app(PermissionScopeService::class)->hasRoleInGlobalScope($owner, DefaultRole::SUPER_ADMIN->value));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.super_admin_bootstrapped',
            'subject_id' => $owner->id,
        ]);

        // Duplicate blocked without --force
        $this->artisan('app:create-super-admin')
            ->assertFailed();

        $this->assertSame(1, AuditLog::query()->where('action', 'auth.super_admin_bootstrapped')->count());
    }
}
