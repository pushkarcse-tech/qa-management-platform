<?php

namespace Tests\Feature\Attachments;

use App\Actions\Projects\AddProjectMember;
use App\Actions\Projects\CreateProject;
use App\Actions\TestCases\CreateTestCase;
use App\Actions\TestCases\SubmitTestExecution;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReviewTicket;
use App\Enums\DefaultRole;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\TestExecution;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Attachments\AttachmentService;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AttachmentSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $tester1;

    private User $tester2;

    private User $outsider;

    private Project $projectA;

    private Project $projectB;

    private Ticket $ticketA;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(RoleAndPermissionSeeder::class);

        $scope = app(PermissionScopeService::class);
        $this->admin = User::factory()->create(['is_active' => true]);
        $scope->syncGlobalRoles($this->admin, [DefaultRole::SUPER_ADMIN->value]);

        $this->projectA = app(CreateProject::class)->handle($this->admin, ['name' => 'Alpha', 'code' => 'ALP']);
        $this->projectB = app(CreateProject::class)->handle($this->admin, ['name' => 'Beta', 'code' => 'BET']);

        $managerRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();
        $testerRole = Role::query()->where('name', DefaultRole::QA_TESTER->value)->whereNull('project_id')->firstOrFail();

        $this->manager = User::factory()->create(['is_active' => true]);
        $this->tester1 = User::factory()->create(['is_active' => true]);
        $this->tester2 = User::factory()->create(['is_active' => true]);
        $this->outsider = User::factory()->create(['is_active' => true]);

        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->manager, [$managerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->tester1, [$testerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectA, $this->tester2, [$testerRole->id]);
        app(AddProjectMember::class)->handle($this->admin, $this->projectB, $this->outsider, [$testerRole->id]);

        $this->ticketA = app(CreateTicket::class)->handle($this->tester1, $this->projectA, [
            'title' => 'Evidence ticket',
            'description' => 'Upload test',
            'severity_id' => $this->projectA->severities()->first()->id,
            'priority_id' => $this->projectA->priorities()->first()->id,
        ]);
    }

    public function test_private_upload_preview_download_headers_and_d05_boundaries(): void
    {
        $service = app(AttachmentService::class);
        $png = UploadedFile::fake()->image('screenshot.png', 100, 100);

        $attachment = $service->store($this->tester1, $this->projectA, Attachment::TYPE_TICKET, $this->ticketA->id, $png);

        // Stored privately with randomized UUID filename (never original filename)
        $this->assertSame('local', $attachment->disk);
        $this->assertStringStartsWith("attachments/{$this->projectA->id}/ticket/", $attachment->storage_path);
        $this->assertStringNotContainsString('screenshot', $attachment->storage_path);
        Storage::disk('local')->assertExists($attachment->storage_path);

        // Authorized preview & download carry strict security headers
        $preview = $this->actingAs($this->manager)->get(route('attachments.preview', $attachment));
        $preview->assertOk();
        $this->assertSame('nosniff', $preview->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('sandbox', (string) $preview->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('inline', (string) $preview->headers->get('Content-Disposition'));

        $download = $this->actingAs($this->tester2)->get(route('attachments.download', $attachment));
        $download->assertOk();
        $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));

        // Cross-project outsider & D-05 Super Admin are strictly denied (403)
        $this->actingAs($this->outsider)->get(route('attachments.download', $attachment))->assertForbidden();
        $this->actingAs($this->admin)->get(route('attachments.download', $attachment))->assertForbidden();
        $this->actingAs($this->admin)->get(route('projects.attachments', $this->projectA))->assertForbidden();

        // Archival preserves row and blocks subsequent access; hard delete throws
        $service->archive($this->manager, $attachment);
        $this->actingAs($this->manager)->get(route('attachments.download', $attachment))->assertForbidden();

        $this->expectException(LogicException::class);
        $attachment->delete();
    }

    public function test_mime_spoofing_blocked_extensions_zip_download_only_and_quotas(): void
    {
        $service = app(AttachmentService::class);

        // Spoofed PNG containing PHP code MUST be rejected by server-side finfo MIME check
        $spoofed = UploadedFile::fake()->createWithContent('evil.png', '<?php echo "pwned"; ?>');
        try {
            $service->store($this->tester1, $this->projectA, Attachment::TYPE_TICKET, $this->ticketA->id, $spoofed);
            $this->fail('Expected ValidationException on spoofed MIME file.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Blocked extensions (.php, .html, .svg, .exe, .docm)
        foreach (['shell.php', 'page.html', 'xss.svg', 'bin.exe', 'macro.docm'] as $bad) {
            $file = UploadedFile::fake()->createWithContent($bad, 'test payload');
            try {
                $service->store($this->tester1, $this->projectA, Attachment::TYPE_TICKET, $this->ticketA->id, $file);
                $this->fail("Expected ValidationException for {$bad}");
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }

        // Real ZIP allowed but download-only (preview returns 403)
        $tmpZip = tempnam(sys_get_temp_dir(), 'qazip');
        $zip = new \ZipArchive;
        $zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('log.txt', 'sample log');
        $zip->close();
        $zipUpload = new UploadedFile($tmpZip, 'logs.zip', 'application/zip', null, true);
        $zipAtt = $service->store($this->tester1, $this->projectA, Attachment::TYPE_TICKET, $this->ticketA->id, $zipUpload);
        @unlink($tmpZip);

        $this->actingAs($this->tester1)->get(route('attachments.download', $zipAtt))->assertOk();
        $this->actingAs($this->tester1)->get(route('attachments.preview', $zipAtt))->assertForbidden();

        // Ticket max 5 files enforced
        for ($i = 0; $i < 4; $i++) {
            $txt = UploadedFile::fake()->createWithContent("note-{$i}.txt", "Log content {$i}");
            $service->store($this->tester1, $this->projectA, Attachment::TYPE_TICKET, $this->ticketA->id, $txt);
        }

        $this->expectException(ValidationException::class);
        $sixth = UploadedFile::fake()->createWithContent('note-6.txt', 'Over limit');
        $service->store($this->tester1, $this->projectA, Attachment::TYPE_TICKET, $this->ticketA->id, $sixth);
    }

    public function test_execution_evidence_is_independent_per_run_and_authorized(): void
    {
        $approved = app(ReviewTicket::class)->handle($this->manager, $this->ticketA, 'approved', 'OK');
        $tc = app(CreateTestCase::class)->handle($this->manager, $approved, [
            'title' => 'Evidence case',
            'test_steps' => 'Run',
            'expected_result' => 'OK',
            'priority_id' => $this->projectA->priorities()->first()->id,
            'assigned_tester_id' => $this->tester1->id,
        ]);

        /** @var TestExecution $run1 */
        $run1 = app(SubmitTestExecution::class)->handle($this->tester1, $tc, 'fail', 'Failed first time');
        /** @var TestExecution $run2 */
        $run2 = app(SubmitTestExecution::class)->handle($this->tester1, $tc->fresh(), 'pass', 'Passed on retest');

        $service = app(AttachmentService::class);
        $ev1 = $service->store($this->tester1, $this->projectA, Attachment::TYPE_TEST_EXECUTION, $run1->id, UploadedFile::fake()->createWithContent('fail.txt', 'Run 1 failure'));
        $ev2 = $service->store($this->tester1, $this->projectA, Attachment::TYPE_TEST_EXECUTION, $run2->id, UploadedFile::fake()->createWithContent('pass.txt', 'Run 2 pass'));

        $this->assertCount(1, $run1->attachments);
        $this->assertCount(1, $run2->attachments);
        $this->assertSame($ev1->id, $run1->attachments->first()->id);
        $this->assertSame($ev2->id, $run2->attachments->first()->id);

        // Manager & owning tester can download; unrelated tester2 & outsider cannot
        $this->actingAs($this->manager)->get(route('attachments.download', $ev1))->assertOk();
        $this->actingAs($this->tester1)->get(route('attachments.download', $ev1))->assertOk();
        $this->actingAs($this->tester2)->get(route('attachments.download', $ev1))->assertForbidden();
        $this->actingAs($this->outsider)->get(route('attachments.download', $ev1))->assertForbidden();
    }
}
