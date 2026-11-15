@props(['document' => null])
<p @class(['document-state', 'document-state--success' => $document]) role="status" aria-live="polite" data-document-state>{{ $document ? 'Sudah diunggah' : 'Belum diunggah' }}</p>
<div class="document-preview d-flex flex-wrap align-items-center gap-2 mb-3" @unless($document) hidden @endunless data-document-preview>
    <span class="document-file-name" data-document-name>{{ $document?->nama_asli }}</span>
    <span class="text-secondary small" data-document-version>{{ $document ? 'Versi '.$document->versi : '' }}</span>
    <a class="btn btn-sm btn-outline-primary" href="{{ $document ? route($document->canPreview() ? 'documents.preview' : 'documents.show', $document) : '#' }}" target="_blank" rel="noopener" aria-label="{{ $document ? ($document->canPreview() ? 'Pratinjau ' : 'Unduh ').$document->nama_asli.' (tab baru)' : '' }}" data-document-link><span data-document-link-label>{{ $document?->canPreview() ? 'Pratinjau' : 'Unduh dokumen' }}</span><span class="visually-hidden"> (tab baru)</span></a>
</div>
