<?php

namespace App\Providers;

use App\Listeners\AuthAuditSubscriber;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Release;
use App\Models\TestCase;
use App\Models\TestExecution;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserInvitation;
use App\Policies\AttachmentPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\ReleasePolicy;
use App\Policies\TestCasePolicy;
use App\Policies\TestExecutionPolicy;
use App\Policies\TicketPolicy;
use App\Policies\UserInvitationPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Confirmed D-PHASE1-AUTH password baseline: minimum 12 characters.
        Password::defaults(static function (): Password {
            return Password::min(12)
                ->letters()
                ->mixedCase()
                ->numbers();
        });

        // Explicit policies — NO unrestricted Gate::before bypass (confirmed D-05).
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(UserInvitation::class, UserInvitationPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(TestCase::class, TestCasePolicy::class);
        Gate::policy(TestExecution::class, TestExecutionPolicy::class);
        Gate::policy(Attachment::class, AttachmentPolicy::class);
        Gate::policy(Release::class, ReleasePolicy::class);

        Event::subscribe(AuthAuditSubscriber::class);
    }
}
