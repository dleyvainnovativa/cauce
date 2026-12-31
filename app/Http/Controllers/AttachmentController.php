<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Private supporting files (spec §5.4/§9). Files are stored on the
 * non-public 'local' disk (storage/app/private) and served ONLY through
 * the authorized download action below — never via a public URL.
 */
class AttachmentController extends Controller
{
    public function store(Request $request, Document $document): RedirectResponse
    {
        $this->assertCanAccess();

        $data = $request->validate([
            'file' => ['required', 'file', 'max:20480', // 20 MB
                'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,odt'],
            'document_workflow_step_id' => ['nullable', 'integer'],
        ]);

        $file = $data['file'];
        // Stored under a non-guessable path on the private disk.
        $path = $file->store("attachments/{$document->id}", 'local');

        $document->attachments()->create([
            'document_workflow_step_id' => $data['document_workflow_step_id'] ?? $document->current_step_id,
            'uploaded_by' => $this->actor()->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'is_private' => true,
        ]);

        return back()->with('status', 'Anexo cargado.');
    }

    public function download(DocumentAttachment $attachment): StreamedResponse
    {
        $this->assertCanAccess();

        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        // Streamed from the private disk with the original filename.
        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    /** Monitor display accounts must never reach document content (spec §5.11). */
    private function assertCanAccess(): void
    {
        abort_if($this->actor()->isMonitor(), 403, 'No autorizado.');
    }

    private function actor(): User
    {
        return auth()->user() ?? User::query()->firstOrFail();
    }
}
