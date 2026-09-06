<?php

namespace App\Domain\Applications\Services;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\DocumentUpload;
use App\Models\Registration;
use App\Models\RegistrationSubmission;
use App\Support\DisplayName;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

final class SubmissionPdfData
{
    /** @return array<string, mixed> */
    public function biodata(Registration $registration, RegistrationSubmission $submission): array
    {
        $profile = $submission->profile_snapshot;
        $application = $submission->application_snapshot;
        $categoryCode = $application['category_code'] ?? $registration->category->code;
        $requirements = collect($submission->requirement_snapshot);
        $level = $application['upkp_level_name'] ?? $registration->upkpLevel?->name;
        $degreeLevel = in_array(strtoupper(str_replace(' ', '', (string) $level)), ['S-1', 'S-2', 'S-3', 'S1', 'S2', 'S3'], true);

        return [
            'view' => match ($categoryCode) {
                'ud-i' => 'pdf.biodata-ud1',
                'ud-ii' => 'pdf.biodata-ud2',
                'upkp' => 'pdf.biodata-upkp',
                default => abort(422, 'Kategori pengajuan tidak mendukung Biodata.'),
            },
            'document_title' => 'Biodata Peserta',
            'profile' => $profile,
            'display_name' => DisplayName::combine($profile['full_name'] ?? '', $profile['title'] ?? null),
            'category' => $application['category_name'] ?? $registration->category->name,
            'level' => $level,
            'paper_title' => data_get($application, 'category_data.paper_title'),
            'paper_document' => $requirements->firstWhere('code', 'paper'),
            'upkp_documents' => $requirements
                ->whereIn('code', ['diploma', 'transcript', 'study_recommendation', 'pddikti', ...($degreeLevel ? ['paper'] : [])])
                ->values(),
            'photo_data_uri' => $this->photoDataUri($requirements),
            'generated_at' => now()->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT',
        ];
    }

    /** @return array<string, mixed> */
    public function proof(Registration $registration, RegistrationSubmission $submission): array
    {
        $profile = $submission->profile_snapshot;
        $application = $submission->application_snapshot;
        $verification = $registration->statusHistories()
            ->with('actor')
            ->where('to_status', ApplicationStatus::Verified->value)
            ->latest('changed_at')
            ->firstOrFail();

        return [
            'document_title' => 'Bukti Registrasi',
            'registration_code' => $registration->code,
            'display_name' => DisplayName::combine($profile['full_name'] ?? '', $profile['title'] ?? null),
            'nip' => $profile['nip'] ?? '—',
            'institution' => $profile['institution_name'] ?? '—',
            'work_unit' => $profile['work_unit_name'] ?? '—',
            'period' => $application['period_name'] ?? $registration->period->name,
            'category' => $application['category_name'] ?? $registration->category->name,
            'level' => $application['upkp_level_name'] ?? $registration->upkpLevel?->name,
            'status' => ApplicationStatus::Verified->label(),
            'verified_at' => $verification->changed_at->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT',
            'verifier_name' => $verification->actor->name,
            'generated_at' => now()->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT',
        ];
    }

    private function photoDataUri(Collection $requirements): ?string
    {
        $documentId = data_get($requirements->firstWhere('code', 'photo'), 'document_upload_id');

        if (! $documentId || ! ($document = DocumentUpload::query()->find($documentId))) {
            return null;
        }

        $disk = Storage::disk($document->disk);

        if (! $disk->exists($document->path)) {
            return null;
        }

        return 'data:'.$document->mime_type.';base64,'.base64_encode($disk->get($document->path));
    }
}
