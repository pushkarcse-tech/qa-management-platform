<?php

namespace Tests\Feature\Content;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\SubmitTestExecution;
use App\Actions\Tickets\AddTicketComment;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Enums\DefaultRole;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use App\Services\Content\RichTextSanitizer;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RichTextSanitizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sanitizer_preserves_allowed_formatting_and_blocks_xss(): void
    {
        $sanitizer = app(RichTextSanitizer::class);

        $dirty = '<h2>Steps</h2><p>Run <strong>bold</strong>, <em>italic</em>, <u>underline</u>, <s>strike</s>, and <code>code()</code>.</p>'
            .'<ul><li>One</li></ul><ol><li>Two</li></ol><blockquote>Note</blockquote><pre><code>echo 1</code></pre>'
            .'<script>alert(1)</script>'
            .'<p onclick="alert(2)">Click me</p>'
            .'<iframe src="https://evil.test"></iframe>'
            .'<svg onload="alert(3)"></svg>'
            .'<a href="javascript:alert(4)">Bad</a>'
            .'<a href="https://example.com" style="color:red">Good</a>';

        $clean = $sanitizer->sanitize($dirty);

        $this->assertStringContainsString('<h2>Steps</h2>', $clean);
        $this->assertStringContainsString('<strong>bold</strong>', $clean);
        $this->assertStringContainsString('<em>italic</em>', $clean);
        $this->assertStringContainsString('<u>underline</u>', $clean);
        $this->assertStringContainsString('<s>strike</s>', $clean);
        $this->assertStringContainsString('<blockquote>Note</blockquote>', $clean);
        $this->assertStringContainsString('<pre><code>echo 1</code></pre>', $clean);
        $this->assertStringContainsString('href="https://example.com"', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('<svg', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('style=', $clean);

        // Legacy plain-text renders safely with escaped entities and line breaks
        $plain = $sanitizer->renderHtml("Line 1\n<script>x</script>");
        $this->assertStringContainsString('Line 1<br>', $plain);
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $plain);

        // Empty HTML markup detected as empty
        $this->assertTrue($sanitizer->isEmpty('<p><br></p>'));
        $this->assertTrue($sanitizer->isEmpty('<p>   &nbsp;  </p>'));
    }

    public function test_empty_rich_text_html_rejected_in_ticket_comment_and_fail_execution(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $scope = app(PermissionScopeService::class);
        $admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        $project = app(CreateProject::class)->handle($admin, ['name' => 'RT', 'code' => 'RTX']);
        $mgrRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $mgr = User::factory()->create(['is_active' => true]);
        $tester = User::factory()->create(['is_active' => true]);
        app(AddProjectMember::class)->handle($admin, $project, $mgr, [$mgrRole->id]);
        app(AddProjectMember::class)->handle($admin, $project, $tester, [$testerRole->id]);

        $severityId = $project->severities()->first()->id;
        $priorityId = $project->priorities()->first()->id;

        // Empty Tiptap markup rejected for ticket description
        try {
            app(CreateTicket::class)->handle($tester, $project, [
                'title' => 'Empty HTML test',
                'description' => '<p><br></p>',
                'severity_id' => $severityId,
                'priority_id' => $priorityId,
            ]);
            $this->fail('Expected ValidationException for empty rich-text description.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Valid HTML sanitized on save
        $ticket = app(CreateTicket::class)->handle($tester, $project, [
            'title' => 'Sanitized HTML ticket',
            'description' => '<p>Hello <script>alert(1)</script><strong>QA</strong></p>',
            'severity_id' => $severityId,
            'priority_id' => $priorityId,
        ]);
        $this->assertStringNotContainsString('<script', $ticket->description);
        $this->assertStringContainsString('<strong>QA</strong>', $ticket->description);

        // Empty HTML comment rejected
        try {
            app(AddTicketComment::class)->handle($tester, $ticket, '<p>  </p>');
            $this->fail('Expected ValidationException for empty HTML comment.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Empty HTML observation rejected on Fail execution
        $approved = app(ReviewTicket::class)->handle($mgr, $ticket, 'approved', 'OK');
        $tc = app(CreateTestCase::class)->handle($mgr, $approved, [
            'title' => 'Check obs',
            'test_steps' => 'Step',
            'expected_result' => 'OK',
            'priority_id' => $priorityId,
            'assigned_tester_id' => $tester->id,
        ]);

        $this->expectException(ValidationException::class);
        app(SubmitTestExecution::class)->handle($tester, $tc, 'fail', '<p><br></p>');
    }
}
