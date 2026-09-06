<?php

namespace App\Http\Controllers\Participant;

use App\Domain\Documents\Services\PrivateUploadService;
use App\Http\Controllers\Controller;
use App\Models\PeriodRequirement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DocumentUploadController extends Controller
{
    public function store(Request $request, PeriodRequirement $periodRequirement, PrivateUploadService $service): RedirectResponse
    {
        $validated = $request->validate([
            'document' => ['required', 'file'],
        ]);

        $service->store($request->user(), $periodRequirement, $validated['document']);

        return back()->with('status', 'Berkas berhasil disimpan secara privat.');
    }
}
