<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Private storage for sensitive uploads (ID photos, contracts).
 *
 *  - Files live on the private disk (storage/app/private), never under /public,
 *    so there is no URL that leads to them.
 *  - The content is encrypted with the app key before it touches the disk.
 *  - The file name is random; the original name from the browser is never used.
 *  - The type is taken from the file's real content, not from what the browser claims.
 */
class DocumentVault
{
    /** @return array{path: string, mime: string} what to remember about the stored file */
    public function store(UploadedFile $file, string $folder): array
    {
        return $this->storeContent($file->getContent(), $file->getMimeType() ?: 'application/octet-stream', $folder);
    }

    /** @return array{path: string, mime: string} */
    public function storeContent(string $content, string $mime, string $folder): array
    {
        $path = trim($folder, '/').'/'.Str::random(40).'.enc';
        Storage::disk('local')->put($path, Crypt::encryptString($content));

        return ['path' => $path, 'mime' => $mime];
    }

    /** @param  array{path: string, mime: string}  $document */
    public function read(array $document): ?string
    {
        $encrypted = Storage::disk('local')->get($document['path']);

        return $encrypted === null ? null : Crypt::decryptString($encrypted);
    }

    /** @param  array{path: string, mime: string}|null  $document */
    public function delete(?array $document): void
    {
        if ($document !== null) {
            Storage::disk('local')->delete($document['path']);
        }
    }
}
