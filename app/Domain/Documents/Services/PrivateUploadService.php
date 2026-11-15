<?php

namespace App\Domain\Documents\Services;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\RevisionScope;
use App\Models\DocumentUpload;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class PrivateUploadService
{
    public function __construct(private readonly PhotoRuleValidator $photoValidator) {}

    public function store(User $owner, PeriodRequirement $requirement, UploadedFile $file): DocumentUpload
    {
        return $this->storeFile($owner, $requirement, $file, false);
    }

    public function storeRevision(User $owner, Registration $registration, string $snapshotKey, UploadedFile $file): DocumentUpload
    {
        return DB::transaction(function () use ($owner, $registration, $snapshotKey, $file): DocumentUpload {
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);

            if ($locked->peserta_id !== $owner->id) {
                abort(403);
            }

            if ($locked->status !== ApplicationStatus::RevisionRequired) {
                throw ValidationException::withMessages(['status' => 'Dokumen hanya dapat diganti saat pengajuan memerlukan perbaikan.']);
            }

            $entry = app(RevisionScope::class)->for($locked)['documents']->get($snapshotKey);

            if (! is_array($entry)) {
                throw ValidationException::withMessages(['document' => 'Dokumen ini tidak tersedia pada pengajuan yang diperbaiki.']);
            }

            $periodRequirement = PeriodRequirement::query()->findOrFail($entry['snapshot']['persyaratan_periode_id']);

            return $this->storeFile($owner, $periodRequirement, $file, true);
        }, 3);
    }

    private function storeFile(User $owner, PeriodRequirement $requirement, UploadedFile $file, bool $allowInactive): DocumentUpload
    {
        $requirement->loadMissing('requirement');
        $errors = $this->validationErrors($requirement, $file);

        if ($errors !== []) {
            throw ValidationException::withMessages(['document' => $errors]);
        }

        $photoContents = $requirement->requirement->kode === 'pas-foto' ? $this->photoValidator->normalize($file) : null;

        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = strtolower((string) $file->getMimeType());
        $uuid = (string) Str::uuid();
        $temporaryPath = '_temporary/'.$uuid.'.part';
        $finalPath = 'documents/'.$uuid.'.'.$extension;
        $disk = Storage::disk('private');

        try {
            $stream = fopen($file->getRealPath(), 'rb');

            if ($stream === false) {
                throw new RuntimeException('Berkas unggahan tidak dapat dibaca.');
            }

            try {
                if (! $disk->put($temporaryPath, $photoContents ?? $stream)) {
                    throw new RuntimeException('Berkas sementara tidak dapat disimpan.');
                }
            } finally {
                fclose($stream);
            }

            return DB::transaction(function () use ($owner, $requirement, $file, $photoContents, $extension, $mimeType, $temporaryPath, $finalPath, $disk, $allowInactive): DocumentUpload {
                $lockedOwner = User::query()->lockForUpdate()->findOrFail($owner->id);
                $lockedRequirement = PeriodRequirement::query()
                    ->with('requirement')
                    ->lockForUpdate()
                    ->findOrFail($requirement->id);

                if (! $allowInactive && (! $lockedRequirement->aktif || ! $lockedRequirement->requirement->aktif)) {
                    throw ValidationException::withMessages([
                        'document' => 'Persyaratan ini sudah tidak aktif.',
                    ]);
                }

                $existing = DocumentUpload::query()
                    ->where('pemilik_id', $lockedOwner->id)
                    ->where('persyaratan_periode_id', $lockedRequirement->id)
                    ->lockForUpdate()
                    ->get();
                $nextVersion = ((int) $existing->max('versi')) + 1;

                DocumentUpload::query()
                    ->whereKey($existing->pluck('id'))
                    ->where('terbaru', true)
                    ->update(['terbaru' => false, 'slot_terbaru' => null]);

                $dimensions = $photoContents !== null ? getimagesizefromstring($photoContents) : (str_starts_with($mimeType, 'image/') ? @getimagesize($file->getRealPath()) : false);
                $document = $lockedOwner->documentUploads()->create([
                    'persyaratan_periode_id' => $lockedRequirement->id,
                    'versi' => $nextVersion,
                    'terbaru' => true,
                    'media_penyimpanan' => 'private',
                    'jalur' => $finalPath,
                    'nama_asli' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                    'ekstensi' => $extension,
                    'tipe_mime' => $mimeType,
                    'ukuran_bita' => $photoContents !== null ? strlen($photoContents) : (int) $file->getSize(),
                    'lebar' => $dimensions === false ? null : $dimensions[0],
                    'tinggi' => $dimensions === false ? null : $dimensions[1],
                    'hash_sha256' => $photoContents !== null ? hash('sha256', $photoContents) : hash_file('sha256', $file->getRealPath()),
                ]);

                if (! $disk->move($temporaryPath, $finalPath)) {
                    throw new RuntimeException('Berkas tidak dapat dipindahkan ke penyimpanan privat.');
                }

                return $document;
            }, 3);
        } catch (Throwable $exception) {
            $disk->delete([$temporaryPath, $finalPath]);

            throw $exception;
        }
    }

    /** @return list<string> */
    private function validationErrors(PeriodRequirement $applicability, UploadedFile $file): array
    {
        if (! $file->isValid()) {
            return ['Berkas gagal diunggah. Silakan pilih berkas kembali.'];
        }

        $definition = $applicability->requirement;
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = strtolower((string) $file->getMimeType());
        $errors = [];

        if (! in_array($extension, $definition->uploadExtensions(), true)) {
            $errors[] = 'Ekstensi berkas tidak sesuai dengan persyaratan.';
        }

        if (! in_array($mimeType, $definition->uploadMimeTypes(), true)) {
            $errors[] = 'Jenis isi berkas tidak sesuai dengan persyaratan.';
        }

        $maximumKb = $definition->maxUploadSizeKb();

        if (($file->getSize() ?: 0) > $maximumKb * 1024) {
            $errors[] = "Ukuran berkas tidak boleh melebihi {$maximumKb} KB.";
        }

        if ($definition->kode === 'pas-foto') {
            $errors = [...$errors, ...$this->photoValidator->validate($file)];
        }

        return array_values(array_unique($errors));
    }
}
