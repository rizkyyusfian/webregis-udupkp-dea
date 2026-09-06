<?php

namespace App\Domain\Applications\Services;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\InAppNotification;
use App\Models\Registration;

final class ApplicationNotificationService
{
    public function statusChanged(Registration $registration, ApplicationStatus $status): void
    {
        $content = match ($status) {
            ApplicationStatus::UnderReview => ['Verifikasi dimulai', 'Pengajuan Anda sedang diperiksa oleh Administrator BKDD.'],
            ApplicationStatus::RevisionRequired => ['Perbaikan diperlukan', 'Pengajuan memerlukan perbaikan. Buka rincian pengajuan untuk melihat item dan catatan yang harus diperbaiki.'],
            ApplicationStatus::Resubmitted => ['Perbaikan telah dikirim', 'Perbaikan pengajuan berhasil dikirim dan menunggu pemeriksaan berikutnya.'],
            ApplicationStatus::Verified => ['Registrasi terverifikasi', 'Pengajuan telah terverifikasi. Bukti Registrasi kini dapat diunduh.'],
            ApplicationStatus::Ineligible => ['Pengajuan tidak memenuhi syarat', 'Hasil pemeriksaan menyatakan pengajuan tidak memenuhi syarat. Lihat riwayat untuk keterangannya.'],
            ApplicationStatus::Cancelled => ['Pengajuan dibatalkan', 'Pengajuan telah dibatalkan dan tetap tersimpan sebagai riwayat.'],
            ApplicationStatus::Submitted => ['Pengajuan berhasil dikirim', 'Pengajuan telah diterima dan menunggu pemeriksaan Administrator BKDD.'],
            ApplicationStatus::Draft => ['Draf tersimpan', 'Draf pengajuan berhasil disimpan.'],
        };

        InAppNotification::create([
            'user_id' => $registration->participant_id,
            'registration_id' => $registration->id,
            'type' => $status->value,
            'title' => $content[0],
            'message' => $content[1],
        ]);
    }
}
