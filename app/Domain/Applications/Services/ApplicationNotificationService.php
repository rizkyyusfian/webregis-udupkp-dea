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
            ApplicationStatus::RevisionRequired => ['Perbaikan diperlukan', 'Pengajuan memerlukan perbaikan. Buka rincian pengajuan untuk melihat catatan Administrator BKDD.'],
            ApplicationStatus::Resubmitted => ['Perbaikan telah dikirim', 'Perbaikan pengajuan berhasil dikirim dan menunggu pemeriksaan berikutnya.'],
            ApplicationStatus::Verified => ['Registrasi terverifikasi', 'Pengajuan telah terverifikasi. Bukti Registrasi kini dapat diunduh.'],
            ApplicationStatus::Ineligible => ['Pengajuan tidak memenuhi syarat', 'Hasil pemeriksaan menyatakan pengajuan tidak memenuhi syarat. Lihat riwayat untuk keterangannya.'],
            ApplicationStatus::Cancelled => ['Pengajuan dibatalkan', 'Pengajuan telah dibatalkan dan tetap tersimpan sebagai riwayat.'],
            ApplicationStatus::Submitted => ['Pengajuan berhasil dikirim', 'Pengajuan telah diterima dan menunggu pemeriksaan Administrator BKDD.'],
            ApplicationStatus::Draft => ['Draf tersimpan', 'Draf pengajuan berhasil disimpan.'],
        };

        InAppNotification::create([
            'pengguna_id' => $registration->peserta_id,
            'pendaftaran_id' => $registration->id,
            'jenis' => $status->value,
            'judul' => $content[0],
            'pesan' => $content[1],
        ]);
    }
}
