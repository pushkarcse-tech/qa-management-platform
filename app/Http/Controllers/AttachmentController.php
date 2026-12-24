<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AttachmentController extends Controller
{
    public function download(Attachment $attachment): StreamedResponse
    {
        Gate::authorize('download', $attachment);

        return $this->stream($attachment, inline: false);
    }

    public function preview(Attachment $attachment): StreamedResponse
    {
        Gate::authorize('preview', $attachment);

        return $this->stream($attachment, inline: true);
    }

    private function stream(Attachment $attachment, bool $inline): StreamedResponse
    {
        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->storage_path), 404, 'Attachment file not found.');

        $disposition = $inline ? 'inline' : 'attachment';
        $safeHeaderFilename = str_replace(['"', '\\', "\r", "\n"], '_', $attachment->original_filename);

        return new StreamedResponse(function () use ($disk, $attachment): void {
            $stream = $disk->readStream($attachment->storage_path);
            if ($stream === false || $stream === null) {
                return;
            }
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $attachment->mime_type,
            'Content-Length' => (string) $attachment->size_bytes,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeHeaderFilename}\"",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
