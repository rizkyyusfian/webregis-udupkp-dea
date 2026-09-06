<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PublicContent;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicContentDownloadController extends Controller
{
    public function __invoke(PublicContent $publicContent): StreamedResponse
    {
        abort_unless($publicContent->is_active && $publicContent->key === 'download' && $publicContent->file_path, 404);

        return Storage::disk('private')->download($publicContent->file_path, $publicContent->file_name, [
            'Content-Type' => $publicContent->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
