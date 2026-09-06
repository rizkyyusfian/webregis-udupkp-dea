<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePublicContentRequest;
use App\Models\PublicContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class PublicContentController extends Controller
{
    public function index(): View
    {
        return view('admin.content.index', ['items' => PublicContent::query()->orderBy('key')->orderBy('sort_order')->get()]);
    }

    public function store(UpdatePublicContentRequest $request): RedirectResponse
    {
        $this->persist(new PublicContent, $request);

        return back()->with('status', 'Konten publik berhasil ditambahkan.');
    }

    public function update(UpdatePublicContentRequest $request, PublicContent $publicContent): RedirectResponse
    {
        $this->persist($publicContent, $request);

        return back()->with('status', 'Konten publik berhasil diperbarui.');
    }

    public function activate(PublicContent $publicContent): RedirectResponse
    {
        $publicContent->update(['is_active' => true]);

        return back()->with('status', 'Konten publik diaktifkan.');
    }

    public function deactivate(PublicContent $publicContent): RedirectResponse
    {
        $publicContent->update(['is_active' => false]);

        return back()->with('status', 'Konten publik dinonaktifkan tanpa menghapus riwayat.');
    }

    private function persist(PublicContent $content, UpdatePublicContentRequest $request): void
    {
        $attributes = Arr::except($request->validated(), ['file']);
        $attributes['sort_order'] ??= 0;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $attributes += [
                'file_path' => $file->store('public-content', 'private'),
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
            ];
        }

        $content->fill($attributes)->save();
    }
}
