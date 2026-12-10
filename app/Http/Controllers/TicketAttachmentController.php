<?php

namespace App\Http\Controllers;

use App\Models\TicketAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketAttachmentController extends Controller
{
    /**
     * Stream or download an authorized ticket attachment.
     */
    public function show(Request $request, TicketAttachment $attachment): StreamedResponse
    {
        $attachment->loadMissing(['ticket', 'message']);

        Gate::authorize('view', $attachment->ticket);

        if ($attachment->message?->is_internal === true) {
            Gate::authorize('viewInternalNotes', $attachment->ticket);
        }

        $disk = match (true) {
            Storage::disk('local')->exists($attachment->file_path) => 'local',
            Storage::disk('public')->exists($attachment->file_path) => 'public',
            default => abort(404),
        };

        if ($request->boolean('download') || ! ($attachment->isImage() || $attachment->mime_type === 'application/pdf')) {
            return Storage::disk($disk)->download($attachment->file_path, $attachment->filename);
        }

        return Storage::disk($disk)->response($attachment->file_path, $attachment->filename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
