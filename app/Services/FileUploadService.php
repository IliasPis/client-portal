<?php

namespace App\Services;

use App\Models\File;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Every upload of the application goes through here. Files are kept on the
 * private disk under a random name, never in the public folder, and leave
 * the server only through FileDownloadController, which asks a policy.
 */
class FileUploadService
{
    private const DISK = 'local';

    public function store(UploadedFile $upload, User $uploader, string $directory): File
    {
        // The extension is guessed from the content, not taken from the name
        // the browser sent.
        $key = $upload->storeAs($directory, Str::uuid().'.'.$upload->extension(), self::DISK);

        // Inside a transaction that fails, the row disappears by itself. The
        // stored file has to be removed by hand.
        DB::afterRollBack(fn () => Storage::disk(self::DISK)->delete($key));

        return File::create([
            'storage_disk' => self::DISK,
            'storage_key' => $key,
            'original_filename' => $upload->getClientOriginalName(),
            'mime_type' => $upload->getMimeType(),
            'size_bytes' => $upload->getSize(),
            'uploaded_by_user_id' => $uploader->id,
        ]);
    }

    /**
     * Removes the row now and the stored file once the surrounding
     * transaction has been committed.
     */
    public function delete(?File $file): void
    {
        if ($file === null) {
            return;
        }

        $file->delete();

        DB::afterCommit(fn () => Storage::disk($file->storage_disk)->delete($file->storage_key));
    }
}
