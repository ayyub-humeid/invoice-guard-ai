<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Centralised file-storage helper.
 *
 * Uses the DEFAULT filesystem disk (config/filesystems.php → 'default').
 * When you migrate from local to R2/S3, just change FILESYSTEM_DISK in .env — no code changes.
 */
class FileHelper
{
    /**
     * Store an uploaded file with a UUID-based name under the given directory.
     *
     * @return array{path: string, hash: string, original_name: string}
     */
    public static function storeUpload(UploadedFile $file, string $directory = 'invoices'): array
    {
        $extension    = strtolower($file->getClientOriginalExtension());
        $uuid         = (string) Str::uuid();
        $filename     = "{$uuid}.{$extension}";
        $originalName = $file->getClientOriginalName();

        // Compute SHA-256 hash BEFORE storing (from temp upload path).
        $hash = hash_file('sha256', $file->getRealPath());

        // Store using the default disk — no explicit disk parameter.
        $path = $file->storeAs($directory, $filename);

        return [
            'path'          => $path,
            'hash'          => $hash,
            'original_name' => $originalName,
        ];
    }

    /**
     * Delete a file from the default disk.
     */
    public static function delete(string $path): bool
    {
        return Storage::delete($path);
    }

    /**
     * Check if a file exists on the default disk.
     */
    public static function exists(string $path): bool
    {
        return Storage::exists($path);
    }

    /**
     * Get the full URL for a stored file (works with S3/R2 too).
     */
    public static function url(string $path): string
    {
        return Storage::url($path);
    }

    /**
     * Get the file contents from the default disk.
     */
    public static function get(string $path): ?string
    {
        return Storage::get($path);
    }
}
