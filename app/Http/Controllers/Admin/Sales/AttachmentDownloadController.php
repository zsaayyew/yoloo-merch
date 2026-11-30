<?php

namespace App\Http\Controllers\Admin\Sales;

use App\Http\Controllers\Controller;
use App\Models\OrderAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentDownloadController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, OrderAttachment $attachment): StreamedResponse
    {
        abort_unless($request->user()?->hasRole('owner', 'admin'), 403);
        abort_unless($attachment->status->value === 'submitted', 404);

        $path = str_replace('\\', '/', (string) $attachment->stored_path);
        abort_unless(str_starts_with($path, OrderAttachment::FINAL_DIR.'/') && ! str_contains($path, '../'), 404);
        abort_unless(Storage::disk(OrderAttachment::DISK)->exists($path), 404);

        return Storage::disk(OrderAttachment::DISK)->download($path, $attachment->original_name);
    }
}
