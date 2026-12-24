<?php

namespace App\Livewire\Attachments;

use App\Models\Attachment;
use App\Models\Project;
use App\Policies\AttachmentPolicy;
use App\Services\Attachments\AttachmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Reusable Livewire attachment manager for Project, Ticket, TestExecution, and Release owners.
 */
class AttachmentManager extends Component
{
    use WithFileUploads;

    public Project $project;

    public string $attachableType;

    public int $attachableId;

    public string $heading = 'Attachments';

    public bool $compact = false;

    /** @var array<int, TemporaryUploadedFile> */
    public array $uploads = [];

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(
        Project $project,
        string $attachableType,
        int $attachableId,
        string $heading = 'Attachments',
        bool $compact = false,
    ): void {
        $this->project = $project;
        $this->attachableType = $attachableType;
        $this->attachableId = $attachableId;
        $this->heading = $heading;
        $this->compact = $compact;

        $this->assertCanViewOwner();
    }

    public function uploadFiles(AttachmentService $attachmentService): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->resetErrorBag();

        $owner = $this->resolveOwnerModel();
        abort_if($owner === null, 404);

        $actor = Auth::user();
        abort_unless($actor !== null && Gate::forUser($actor)->allows('uploadFor', [Attachment::class, $this->project, $this->attachableType, $owner]), 403);

        if ($this->uploads === []) {
            $this->errorMessage = 'Select at least one file to upload.';

            return;
        }

        $uploadedCount = 0;
        $errors = [];

        foreach ($this->uploads as $file) {
            try {
                $attachmentService->store(
                    actor: $actor,
                    project: $this->project,
                    attachableType: $this->attachableType,
                    attachableId: $this->attachableId,
                    file: $file,
                );
                $uploadedCount++;
            } catch (ValidationException $e) {
                $errors[] = collect($e->errors())->flatten()->first();
            }
        }

        $this->uploads = [];

        if ($uploadedCount > 0) {
            $this->feedbackMessage = "{$uploadedCount} ".($uploadedCount === 1 ? 'file' : 'files').' uploaded to private storage.';
        }

        if ($errors !== []) {
            $this->errorMessage = implode(' ', array_unique($errors));
        }
    }

    public function archiveAttachment(int $attachmentId, AttachmentService $attachmentService): void
    {
        $this->feedbackMessage = null;
        $this->errorMessage = null;

        $attachment = Attachment::query()
            ->where('project_id', $this->project->getKey())
            ->where('attachable_type', $this->attachableType)
            ->where('attachable_id', $this->attachableId)
            ->whereKey($attachmentId)
            ->firstOrFail();

        Gate::authorize('archive', $attachment);

        $attachmentService->archive(Auth::user(), $attachment);
        $this->feedbackMessage = "Archived {$attachment->original_filename}.";
    }

    public function render(): View
    {
        $owner = $this->assertCanViewOwner();
        $actor = Auth::user();
        $rules = AttachmentService::rulesFor($this->attachableType);

        $attachments = Attachment::query()
            ->with('uploader')
            ->where('project_id', $this->project->getKey())
            ->where('attachable_type', $this->attachableType)
            ->where('attachable_id', $this->attachableId)
            ->active()
            ->orderByDesc('id')
            ->get();

        $canUpload = $actor !== null && Gate::forUser($actor)->allows('uploadFor', [Attachment::class, $this->project, $this->attachableType, $owner]);

        return view('livewire.attachments.attachment-manager', [
            'attachments' => $attachments,
            'rules' => $rules,
            'canUpload' => $canUpload,
        ]);
    }

    private function resolveOwnerModel(): ?object
    {
        $probe = new Attachment([
            'project_id' => $this->project->getKey(),
            'attachable_type' => $this->attachableType,
            'attachable_id' => $this->attachableId,
        ]);
        $probe->setRelation('project', $this->project);

        return app(AttachmentService::class)->resolveOwner($probe)['model'] ?? null;
    }

    private function assertCanViewOwner(): object
    {
        $owner = $this->resolveOwnerModel();
        abort_if($owner === null, 404);

        $actor = Auth::user();
        $policy = app(AttachmentPolicy::class);
        abort_unless($actor !== null && $policy->canViewOwner($actor, $this->project, $this->attachableType, $owner), 403);

        return $owner;
    }
}
