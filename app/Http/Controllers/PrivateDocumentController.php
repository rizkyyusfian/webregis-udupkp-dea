<?php

namespace App\Http\Controllers;

use App\Models\DocumentUpload;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PrivateDocumentController extends Controller
{
    public function __invoke(DocumentUpload $documentUpload): BinaryFileResponse
    {
        Gate::authorize('view', $documentUpload);
        $disk = Storage::disk($documentUpload->disk);

        abort_unless($disk->exists($documentUpload->path), 404);

        return response()->download(
            $disk->path($documentUpload->path),
            $this->safeDownloadName($documentUpload),
            ['Content-Type' => $documentUpload->mime_type],
        );
    }

    private function safeDownloadName(DocumentUpload $document): string
    {
        $base = Str::ascii(pathinfo($document->original_name, PATHINFO_FILENAME));
        $base = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $base), '.-_');
        $base = mb_substr($base !== '' ? $base : 'dokumen', 0, 120);

        return $base.'.'.$document->extension;
    }
}
