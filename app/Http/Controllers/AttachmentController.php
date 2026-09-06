<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function download(Attachment $attachment): StreamedResponse
    {
        $this->authorize('download', $attachment);

        return FileStorageService::streamDownload($attachment);
    }

    public function destroy(Attachment $attachment): RedirectResponse
    {
        $this->authorize('delete', $attachment);

        FileStorageService::delete($attachment);

        return back()->with('success', 'Attachment deleted successfully.');
    }
}
