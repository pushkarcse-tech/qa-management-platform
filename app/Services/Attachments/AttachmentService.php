<?php

namespace App\Services\Attachments;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\Release;
use App\Models\TestExecution;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AuditLogger;
use finfo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Centralized, secure private file attachment service (D-16b).
 *
 * - Stores files outside public webroot (`local` disk => `storage/app/private`).
 * - Generates random UUID physical filenames (never trusts user filenames or client MIME types).
 * - Performs byte-level MIME verification via PHP `finfo`.
 * - ZIP files are strictly download-only and NEVER extracted or previewed.
 */
final class AttachmentService
{
    public const string DISK = 'local';

    /**
     * Explicitly blocked dangerous extensions.
     *
     * @var list<string>
     */
    public const array BLOCKED_EXTENSIONS = [
        'php', 'phtml', 'phar', 'html', 'htm', 'xhtml', 'svg', 'svgz',
        'js', 'mjs', 'cjs', 'sh', 'bash', 'zsh', 'exe', 'msi', 'bat',
        'cmd', 'com', 'dll', 'jar', 'py', 'rb', 'pl', 'docm', 'xlsm',
        'pptm', 'hta', 'vbs', 'ps1', 'xml',
    ];

    /**
     * Extension -> allowed server-verified MIME types map.
     *
     * @var array<string, list<string>>
     */
    public const array ALLOWED_MIME_MAP = [
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
        'gif' => ['image/gif'],
        'pdf' => ['application/pdf'],
        'txt' => ['text/plain'],
        'log' => ['text/plain'],
        'csv' => ['text/csv', 'text/plain', 'application/csv', 'text/x-csv'],
        'json' => ['application/json', 'text/plain'],
        'mp4' => ['video/mp4', 'application/mp4'],
        'mov' => ['video/quicktime', 'video/mp4'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
    ];

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array{max_files: int, max_mb: int, extensions: list<string>}
     */
    public static function rulesFor(string $attachableType): array
    {
        return match ($attachableType) {
            Attachment::TYPE_TICKET => [
                'max_files' => 5,
                'max_mb' => 20,
                'extensions' => ['png', 'jpg', 'jpeg', 'webp', 'gif', 'pdf', 'txt', 'log', 'csv', 'json', 'docx', 'xlsx', 'mp4', 'mov', 'zip'],
            ],
            Attachment::TYPE_TEST_EXECUTION => [
                'max_files' => 5,
                'max_mb' => 20,
                'extensions' => ['png', 'jpg', 'jpeg', 'webp', 'gif', 'pdf', 'txt', 'log', 'csv', 'json', 'docx', 'xlsx', 'mp4', 'mov', 'zip'],
            ],
            Attachment::TYPE_PROJECT => [
                'max_files' => 20,
                'max_mb' => 25,
                'extensions' => ['png', 'jpg', 'jpeg', 'webp', 'gif', 'pdf', 'txt', 'log', 'csv', 'json', 'docx', 'xlsx', 'pptx', 'mp4', 'mov', 'zip'],
            ],
            Attachment::TYPE_RELEASE => [
                'max_files' => 10,
                'max_mb' => 25,
                'extensions' => ['png', 'jpg', 'jpeg', 'webp', 'gif', 'pdf', 'txt', 'log', 'csv', 'json', 'docx', 'xlsx', 'pptx', 'mp4', 'mov', 'zip'],
            ],
            default => throw new InvalidArgumentException("Unsupported attachable type: {$attachableType}"),
        };
    }

    /**
     * Resolve owner model strictly within project scope.
     *
     * @return array{project: Project, model: Model}|null
     */
    public function resolveOwner(Attachment $attachment): ?array
    {
        $project = $attachment->project;
        if ($project === null) {
            return null;
        }

        $model = match ($attachment->attachable_type) {
            Attachment::TYPE_PROJECT => (int) $attachment->attachable_id === (int) $project->getKey() ? $project : null,
            Attachment::TYPE_TICKET => Ticket::query()->where('project_id', $project->getKey())->whereKey($attachment->attachable_id)->first(),
            Attachment::TYPE_TEST_EXECUTION => TestExecution::query()->where('project_id', $project->getKey())->whereKey($attachment->attachable_id)->first(),
            Attachment::TYPE_RELEASE => class_exists(Release::class)
                ? Release::query()->where('project_id', $project->getKey())->whereKey($attachment->attachable_id)->first()
                : null,
            default => null,
        };

        return $model !== null ? ['project' => $project, 'model' => $model] : null;
    }

    public function store(
        User $actor,
        Project $project,
        string $attachableType,
        int $attachableId,
        UploadedFile $file,
    ): Attachment {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'file' => __('The uploaded file is invalid or incomplete.'),
            ]);
        }

        $rules = self::rulesFor($attachableType);
        $rawName = $file->getClientOriginalName();
        $extension = strtolower(pathinfo($rawName, PATHINFO_EXTENSION));

        if ($extension === '' || in_array($extension, self::BLOCKED_EXTENSIONS, true) || ! in_array($extension, $rules['extensions'], true)) {
            throw ValidationException::withMessages([
                'file' => __('File type ".'.$extension.'" is not allowed. Allowed types: :types.', [
                    'types' => implode(', ', $rules['extensions']),
                ]),
            ]);
        }

        $sizeBytes = (int) $file->getSize();
        $maxBytes = $rules['max_mb'] * 1024 * 1024;
        if ($sizeBytes <= 0 || $sizeBytes > $maxBytes) {
            throw ValidationException::withMessages([
                'file' => __('File size must be between 1 byte and :max MB.', ['max' => $rules['max_mb']]),
            ]);
        }

        // Server-side byte-level MIME detection (never trust client Content-Type).
        $realPath = $file->getRealPath();
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $realPath ? strtolower((string) $finfo->file($realPath)) : '';

        $allowedMimes = self::ALLOWED_MIME_MAP[$extension] ?? [];
        if ($detectedMime === '' || ! in_array($detectedMime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => __('File content (MIME: :mime) does not match the allowed ".'.$extension.'" format.', [
                    'mime' => $detectedMime ?: 'unknown',
                ]),
            ]);
        }

        $safeOriginal = $this->sanitizeFilename($rawName, $extension);
        $sha256 = $realPath ? (string) hash_file('sha256', $realPath) : '';

        $uuid = (string) Str::uuid();
        $storagePath = "attachments/{$project->getKey()}/{$attachableType}/{$uuid}.{$extension}";

        return DB::transaction(function () use (
            $actor,
            $project,
            $attachableType,
            $attachableId,
            $rules,
            $file,
            $storagePath,
            $safeOriginal,
            $detectedMime,
            $extension,
            $sizeBytes,
            $sha256,
        ): Attachment {
            $activeCount = Attachment::query()
                ->where('attachable_type', $attachableType)
                ->where('attachable_id', $attachableId)
                ->active()
                ->lockForUpdate()
                ->count();

            if ($activeCount >= $rules['max_files']) {
                throw ValidationException::withMessages([
                    'file' => __('Maximum attachment limit reached (:max files).', ['max' => $rules['max_files']]),
                ]);
            }

            $stored = Storage::disk(self::DISK)->putFileAs(
                dirname($storagePath),
                $file,
                basename($storagePath),
                ['visibility' => 'private'],
            );

            if ($stored === false) {
                throw ValidationException::withMessages([
                    'file' => __('Could not persist the uploaded file to private storage.'),
                ]);
            }

            $attachment = Attachment::query()->create([
                'project_id' => $project->getKey(),
                'attachable_type' => $attachableType,
                'attachable_id' => $attachableId,
                'disk' => self::DISK,
                'storage_path' => $storagePath,
                'original_filename' => $safeOriginal,
                'mime_type' => $detectedMime,
                'extension' => $extension,
                'size_bytes' => $sizeBytes,
                'sha256' => $sha256,
                'uploaded_by' => $actor->getKey(),
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'attachment.uploaded',
                subject: $attachment,
                newValues: [
                    'project_id' => $project->getKey(),
                    'attachable_type' => $attachableType,
                    'attachable_id' => $attachableId,
                    'original_filename' => $safeOriginal,
                    'mime_type' => $detectedMime,
                    'size_bytes' => $sizeBytes,
                    'sha256' => $sha256,
                ],
                actor: $actor,
            );

            return $attachment;
        });
    }

    public function archive(User $actor, Attachment $attachment): Attachment
    {
        if ($attachment->isArchived()) {
            return $attachment;
        }

        return DB::transaction(function () use ($actor, $attachment): Attachment {
            /** @var Attachment $locked */
            $locked = Attachment::query()->whereKey($attachment->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isArchived()) {
                $locked->forceFill([
                    'archived_at' => now(),
                    'archived_by' => $actor->getKey(),
                ])->save();

                $this->auditLogger->log(
                    action: 'attachment.archived',
                    subject: $locked,
                    newValues: [
                        'project_id' => $locked->project_id,
                        'attachable_type' => $locked->attachable_type,
                        'attachable_id' => $locked->attachable_id,
                        'original_filename' => $locked->original_filename,
                    ],
                    actor: $actor,
                );
            }

            return $locked;
        });
    }

    private function sanitizeFilename(string $rawName, string $extension): string
    {
        $base = pathinfo(basename($rawName), PATHINFO_FILENAME);
        $clean = preg_replace('/[^A-Za-z0-9._ -]+/', '_', $base) ?? 'file';
        $clean = trim($clean, ' ._-');
        if ($clean === '') {
            $clean = 'evidence';
        }

        return mb_substr($clean, 0, 180).'.'.$extension;
    }
}
