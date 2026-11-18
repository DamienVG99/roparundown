<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Enums\UploadStatus;
use App\Events\InboxUpdated;
use App\Models\Submission;
use App\Models\SubmissionFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Hervatbaar uploaden in stukjes, zonder extra pakketten.
 *
 * 1. POST  /insturen/items               maakt het item + de (nog lege) bestanden aan
 * 2. PATCH /insturen/uploads/{key}       één stukje; header X-Offset moet gelijk zijn aan wat de server al heeft
 * 3. GET   /insturen/uploads/{key}       hoeveel bytes zijn er binnen? (na een afgebroken verbinding)
 *
 * Elk stukje wordt direct achter het deelbestand gezet, dus een afgebroken verbinding kost hooguit één stukje.
 */
class UploadController extends Controller
{
    public const MAX_FILE_BYTES = 600 * 1024 * 1024;

    private const DISK = 'local';

    public function storeSubmission(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'context' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:150'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*.name' => ['required', 'string', 'max:255'],
            'files.*.size' => ['required', 'integer', 'min:1', 'max:'.self::MAX_FILE_BYTES],
            'files.*.type' => ['required', 'string', 'regex:#^(audio|video|image)/#'],
            'files.*.duration' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        $submission = $request->user()->submissions()->create([
            'title' => $data['title'],
            'context' => $data['context'] ?? null,
            'location' => $data['location'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'status' => SubmissionStatus::Uploading,
        ]);

        $files = collect($data['files'])->map(fn (array $f) => $submission->files()->create([
            'upload_key' => (string) Str::uuid(),
            'original_name' => $f['name'],
            'mime_type' => $f['type'],
            'size_bytes' => $f['size'],
            'duration_seconds' => $f['duration'] ?? null,
        ]));

        InboxUpdated::dispatch();

        return response()->json([
            'submission' => $submission->id,
            'files' => $files->map(fn (SubmissionFile $f) => ['key' => $f->upload_key, 'received' => 0])->all(),
        ], 201);
    }

    public function status(Request $request, string $key): JsonResponse
    {
        $file = $this->ownFile($request, $key);
        $this->syncWithDisk($file);

        return response()->json($this->payload($file));
    }

    public function chunk(Request $request, string $key): JsonResponse
    {
        $file = $this->ownFile($request, $key);
        $offset = (int) $request->header('X-Offset', -1);
        $partPath = Storage::disk(self::DISK)->path($this->partName($file));
        @mkdir(dirname($partPath), 0775, true);

        $lock = fopen($partPath.'.lock', 'c');
        flock($lock, LOCK_EX);

        try {
            $file->refresh();

            if ($file->upload_status === UploadStatus::Complete) {
                return response()->json($this->payload($file));
            }

            $this->syncWithDisk($file);

            // Client en server zijn het oneens over de stand: client begint opnieuw vanaf wat de server heeft.
            if ($offset !== $file->received_bytes) {
                return response()->json($this->payload($file), 409);
            }

            $body = $request->getContent();
            $length = strlen($body);

            if ($length === 0 || $offset + $length > $file->size_bytes) {
                return response()->json(['message' => 'Ongeldig stukje.'] + $this->payload($file), 422);
            }

            file_put_contents($partPath, $body, FILE_APPEND);
            $file->received_bytes = $offset + $length;

            if ($file->received_bytes === $file->size_bytes) {
                $this->finish($file, $partPath);
            } else {
                $file->save();
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return response()->json($this->payload($file));
    }

    /** Bestand afspelen of tonen in de inbox (alleen regie en eindredactie, zie routes). Ondersteunt Range voor spoelen. */
    public function show(SubmissionFile $file): BinaryFileResponse
    {
        abort_unless($file->upload_status === UploadStatus::Complete && $file->path, 404);

        return response()->file(Storage::disk($file->disk)->path($file->path), [
            'Content-Type' => $file->mime_type ?? 'application/octet-stream',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function finish(SubmissionFile $file, string $partPath): void
    {
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $file->original_name);
        $final = "submissions/{$file->submission_id}/{$file->upload_key}-{$name}";
        $disk = Storage::disk(self::DISK);
        $disk->makeDirectory(dirname($final));
        rename($partPath, $disk->path($final));
        @unlink($partPath.'.lock');

        $file->forceFill(['path' => $final, 'disk' => self::DISK, 'upload_status' => UploadStatus::Complete])->save();

        $submission = $file->submission;
        $open = $submission->files()->where('upload_status', '!=', UploadStatus::Complete->value)->exists();
        if (! $open && $submission->status === SubmissionStatus::Uploading) {
            $submission->update(['status' => SubmissionStatus::New]);
        }

        InboxUpdated::dispatch();
    }

    /** Wat er echt op schijf staat is leidend (bijv. na een crash tussen schrijven en opslaan). */
    private function syncWithDisk(SubmissionFile $file): void
    {
        if ($file->upload_status === UploadStatus::Complete) {
            return;
        }

        $partPath = Storage::disk(self::DISK)->path($this->partName($file));
        clearstatcache(true, $partPath);
        $onDisk = is_file($partPath) ? filesize($partPath) : 0;

        if ($onDisk > $file->received_bytes) {
            $handle = fopen($partPath, 'r+');
            ftruncate($handle, $file->received_bytes);
            fclose($handle);
        } elseif ($onDisk < $file->received_bytes) {
            $file->update(['received_bytes' => $onDisk]);
        }
    }

    private function ownFile(Request $request, string $key): SubmissionFile
    {
        return SubmissionFile::where('upload_key', $key)
            ->whereHas('submission', fn ($q) => $q->where('reporter_id', $request->user()->id))
            ->firstOrFail();
    }

    private function partName(SubmissionFile $file): string
    {
        return "uploads/tmp/{$file->upload_key}.part";
    }

    /** @return array{key: string, received: int, size: int, complete: bool} */
    private function payload(SubmissionFile $file): array
    {
        return [
            'key' => $file->upload_key,
            'received' => (int) $file->received_bytes,
            'size' => (int) $file->size_bytes,
            'complete' => $file->upload_status === UploadStatus::Complete,
        ];
    }
}
