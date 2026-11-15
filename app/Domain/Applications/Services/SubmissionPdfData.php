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
        $profile = $submission->snapshot_profil;
        $application = $submission->snapshot_pendaftaran;
        $categoryCode = $application['category_code'] ?? $registration->category->kode;
        $persyaratan = collect($submission->snapshot_persyaratan);
        $level = $application['upkp_level_name'] ?? $registration->upkpLevel?->nama;
        $degreeLevel = in_array(strtoupper(str_replace(' ', '', (string) $level)), ['S-1', 'S-2', 'S-3', 'S1', 'S2', 'S3'], true);
        $heading = match ($categoryCode) {
            'ud-i' => 'BIODATA PESERTA UJIAN DINAS TINGKAT I',
            'ud-ii' => 'BIODATA PESERTA UJIAN DINAS TINGKAT II',
            default => 'BIODATA PESERTA UPKP'.($level ? ' '.preg_replace('/^S-([123])$/i', 'S$1', trim($level)) : ''),
        };

        return [
            'view' => match ($categoryCode) {
                'ud-i' => 'pdf.biodata-ud1',
                'ud-ii' => 'pdf.biodata-ud2',
                'upkp' => 'pdf.biodata-upkp',
                default => abort(422, 'Kategori pengajuan tidak mendukung Biodata.'),
            },
            'document_title' => $heading,
            'biodata_heading' => $heading,
            'is_biodata' => true,
            'profile' => $profile,
            'display_name' => DisplayName::combine($profile['nama_lengkap'] ?? '', $profile['gelar'] ?? null),
            'category' => $application['category_name'] ?? $registration->category->nama,
            'level' => $level,
            'paper_title' => data_get($application, 'category_data.paper_title'),
            'paper_document' => $persyaratan->first(fn ($item) => in_array($item['kode'], ['makalah', 'paper'], true)),
            'upkp_documents' => $persyaratan
                ->whereIn('kode', ['ijazah', 'diploma', 'transkrip', 'transcript', 'izin-belajar', 'study_recommendation', 'pddikti', ...($degreeLevel ? ['makalah', 'paper'] : [])])
                ->values(),
            'photo_data_uri' => $this->photoDataUri($persyaratan),
            'generated_at' => now()->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT',
        ];
    }

    /** @return array<string, mixed> */
    public function proof(Registration $registration, RegistrationSubmission $submission): array
    {
        $profile = $submission->snapshot_profil;
        $application = $submission->snapshot_pendaftaran;
        $verification = $registration->statusHistories()
            ->with('actor')
            ->where('status_tujuan', ApplicationStatus::Verified->value)
            ->latest('diubah_pada')
            ->firstOrFail();

        return [
            'document_title' => 'Bukti Registrasi',
            'registration_code' => $registration->kode,
            'display_name' => DisplayName::combine($profile['nama_lengkap'] ?? '', $profile['gelar'] ?? null),
            'nip' => $profile['nip'] ?? '—',
            'institution' => $profile['institution_name'] ?? '—',
            'work_unit' => $profile['work_unit_name'] ?? '—',
            'period' => $application['period_name'] ?? $registration->period->nama,
            'category' => $application['category_name'] ?? $registration->category->nama,
            'level' => $application['upkp_level_name'] ?? $registration->upkpLevel?->nama,
            'status' => ApplicationStatus::Verified->label(),
            'photo_data_uri' => $this->photoDataUri(collect($submission->snapshot_persyaratan)),
            'verification_date' => $verification->diubah_pada->timezone('Asia/Jayapura')->locale('id')->translatedFormat('d F Y'),
            'diverifikasi_pada' => $verification->diubah_pada->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT',
            'verifier_name' => $verification->actor->name,
            'generated_at' => now()->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT',
        ];
    }

    private function photoDataUri(Collection $persyaratan): ?string
    {
        $documentId = data_get($persyaratan->first(fn ($item) => in_array($item['kode'], ['pas-foto', 'photo'], true)), 'unggahan_dokumen_id');

        if (! $documentId || ! ($document = DocumentUpload::query()->find($documentId))) {
            return null;
        }

        $disk = Storage::disk($document->media_penyimpanan);

        if (! $disk->exists($document->jalur)) {
            return null;
        }

        return 'data:'.$document->tipe_mime.';base64,'.base64_encode($disk->get($document->jalur));
    }
}
