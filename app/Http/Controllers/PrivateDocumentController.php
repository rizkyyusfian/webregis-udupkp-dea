<?php

namespace App\Http\Controllers;

use App\Models\DocumentUpload;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

final class PrivateDocumentController extends Controller
{
    public function __invoke(DocumentUpload $documentUpload): BinaryFileResponse
    {
        Gate::authorize('view', $documentUpload);
        $disk = Storage::disk($documentUpload->media_penyimpanan);

        abort_unless($disk->exists($documentUpload->jalur), 404);

        return response()->download(
            $disk->path($documentUpload->jalur),
            $this->safeDownloadName($documentUpload),
            ['Content-Type' => $documentUpload->tipe_mime],
        );
    }

    public function preview(DocumentUpload $documentUpload): BinaryFileResponse
    {
        Gate::authorize('view', $documentUpload);
        abort_unless($documentUpload->canPreview(), 415);
        $disk = Storage::disk($documentUpload->media_penyimpanan);
        abort_unless($disk->exists($documentUpload->jalur), 404);

        return response()->file($disk->path($documentUpload->jalur), [
            'Content-Type' => $documentUpload->tipe_mime,
            'X-Content-Type-Options' => 'nosniff',
        ])->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $this->safeDownloadName($documentUpload));
    }

    private function safeDownloadName(DocumentUpload $document): string
    {
        $base = Str::ascii(pathinfo($document->nama_asli, PATHINFO_FILENAME));
        $base = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $base), '.-_');
        $base = mb_substr($base !== '' ? $base : 'dokumen', 0, 120);

        return $base.'.'.$document->ekstensi;
    }
}
