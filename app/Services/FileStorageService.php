<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileStorageService
{
    public const DISK = 'secure_attachments';
    public const MAX_SIZE_BYTES = 10485760; // 10MB

    public const ALLOWED_MIME_TYPES = [
        'pdf'  => 'application/pdf',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'txt'  => 'text/plain',
        'zip'  => 'application/zip',
    ];

    public const BLOCKED_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'phtml', 'phar', 'exe', 'bat', 'sh', 'cmd', 'js',
        'html', 'htm', 'cgi', 'pl', 'py', 'jar', 'vbs', 'scr', 'dll', 'msi', 'com'
    ];

    public static function store(UploadedFile $file, Model $attachable, User $uploader): Attachment
    {
        self::validateFile($file);

        $clientName = self::sanitizeFilename($file->getClientOriginalName());
        $clientExtension = strtolower($file->getClientOriginalExtension());
        $uuid = (string) Str::uuid();
        $storedFilename = $uuid . '.' . $clientExtension;

        // Subdirectory partitioning by year/month to prevent directory performance degradation
        $folder = date('Y/m');
        $filePath = $folder . '/' . $storedFilename;

        // Read verified MIME type using finfo magic bytes
        $realMime = $file->getMimeType() ?: 'application/octet-stream';
        $fileSize = $file->getSize();

        // Store to secure private disk
        Storage::disk(self::DISK)->putFileAs($folder, $file, $storedFilename);

        $attachment = Attachment::create([
            'uuid' => $uuid,
            'attachable_type' => get_class($attachable),
            'attachable_id' => $attachable->getKey(),
            'original_name' => $clientName,
            'stored_filename' => $storedFilename,
            'mime_type' => $realMime,
            'file_size' => $fileSize,
            'file_path' => $filePath,
            'disk' => self::DISK,
            'uploaded_by' => $uploader->id,
        ]);

        AuditLogService::log(
            'file.uploaded',
            $attachment,
            null,
            [
                'attachment_id' => $attachment->id,
                'uuid' => $attachment->uuid,
                'original_name' => $attachment->original_name,
                'file_size' => $attachment->file_size,
                'mime_type' => $attachment->mime_type,
                'attachable_type' => $attachment->attachable_type,
                'attachable_id' => $attachment->attachable_id,
            ]
        );

        return $attachment;
    }

    public static function validateFile(UploadedFile $file): void
    {
        if (!$file->isValid()) {
            throw new Exception('Invalid file upload.');
        }

        if ($file->getSize() > self::MAX_SIZE_BYTES) {
            throw new Exception('File exceeds the maximum allowable size of 10MB.');
        }

        $extension = strtolower($file->getClientOriginalExtension());

        // Check against blocked dangerous extensions
        if (in_array($extension, self::BLOCKED_EXTENSIONS, true)) {
            throw new Exception("File type .{$extension} is strictly forbidden for security reasons.");
        }

        // Check if extension is in whitelist
        if (!array_key_exists($extension, self::ALLOWED_MIME_TYPES)) {
            throw new Exception("File extension .{$extension} is not permitted. Allowed extensions: " . implode(', ', array_keys(self::ALLOWED_MIME_TYPES)));
        }

        // Server-side magic bytes / MIME verification
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = finfo_file($finfo, $file->getRealPath());
        finfo_close($finfo);

        $expectedMime = self::ALLOWED_MIME_TYPES[$extension];

        // Handle variations (e.g. zip/text alternate mimes)
        $validMimes = (array) $expectedMime;
        if ($extension === 'txt') {
            $validMimes[] = 'text/plain; charset=us-ascii';
            $validMimes[] = 'text/plain; charset=utf-8';
        } elseif ($extension === 'zip') {
            $validMimes[] = 'application/x-zip-compressed';
            $validMimes[] = 'multipart/x-zip';
        }

        if (!in_array($detectedMime, $validMimes, true) && !str_starts_with($detectedMime, 'text/plain')) {
            throw new Exception("File content ({$detectedMime}) does not match the claimed extension ({$extension}). Upload rejected.");
        }
    }

    public static function sanitizeFilename(string $filename): string
    {
        // Strip path traversal characters, null bytes, and unsafe chars
        $name = basename($filename);
        $name = str_replace(["\0", "\\", "/", "..", "<", ">", ":", "\"", "|", "?", "*"], "", $name);
        return substr($name, 0, 200);
    }

    public static function streamDownload(Attachment $attachment): StreamedResponse
    {
        if (!Storage::disk($attachment->disk)->exists($attachment->file_path)) {
            abort(404, 'File not found on storage server.');
        }

        AuditLogService::log(
            'file.downloaded',
            $attachment,
            null,
            [
                'attachment_id' => $attachment->id,
                'uuid' => $attachment->uuid,
                'original_name' => $attachment->original_name,
            ]
        );

        $safeName = self::sanitizeFilename($attachment->original_name);

        return Storage::disk($attachment->disk)->download(
            $attachment->file_path,
            $safeName,
            [
                'X-Content-Type-Options' => 'nosniff',
                'Content-Type' => $attachment->mime_type,
                'Cache-Control' => 'private, no-transform, no-store, must-revalidate',
                'Pragma' => 'no-cache',
            ]
        );
    }

    public static function delete(Attachment $attachment): bool
    {
        if (Storage::disk($attachment->disk)->exists($attachment->file_path)) {
            Storage::disk($attachment->disk)->delete($attachment->file_path);
        }

        AuditLogService::log(
            'file.deleted',
            $attachment,
            [
                'uuid' => $attachment->uuid,
                'original_name' => $attachment->original_name,
            ],
            null
        );

        return (bool) $attachment->delete();
    }
}
