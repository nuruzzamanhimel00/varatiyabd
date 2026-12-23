<?php

namespace App\Services\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Stores support attachments on the private disk and serves them back.
 *
 * Files are renamed to a random name with an extension taken from the
 * content-sniffed MIME type (never from the client), so a hostile file name
 * or a mislabelled upload cannot become executable or web-accessible.
 */
final class AttachmentStorage
{
    /**
     * Extension for every MIME type the upload rules accept.
     *
     * @var array<string, string>
     */
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    public static function diskName(): string
    {
        return (string) config('support.attachments.disk');
    }

    /**
     * Validation rules for one uploaded file (MIME type is read from the content).
     *
     * @return list<string>
     */
    public static function fileRules(): array
    {
        return [
            'file',
            'mimes:'.implode(',', (array) config('support.attachments.mimes')),
            'max:'.(int) config('support.attachments.max_kb'),
        ];
    }

    /**
     * Store the file under `$directory` and describe it.
     *
     * @return array{disk: string, path: string, name: string, mime: string, size: int}
     */
    public function store(UploadedFile $file, string $directory): array
    {
        $mime = (string) $file->getMimeType();
        $extension = self::EXTENSIONS[$mime] ?? 'bin';
        $disk = self::diskName();
        $path = Storage::disk($disk)->putFileAs(
            $directory,
            $file,
            Str::lower((string) Str::ulid()).'.'.$extension,
        );

        if ($path === false) {
            throw new \RuntimeException('Could not store the attachment.');
        }

        return [
            'disk' => $disk,
            'path' => $path,
            'name' => self::cleanName($file->getClientOriginalName()),
            'mime' => $mime,
            'size' => (int) $file->getSize(),
        ];
    }

    public function exists(string $disk, string $path): bool
    {
        return Storage::disk($disk)->exists($path);
    }

    public function delete(string $disk, string $path): void
    {
        Storage::disk($disk)->delete($path);
    }

    /**
     * Force a download; the type is the stored one and sniffing is disabled.
     */
    public function download(string $disk, string $path, string $name, string $mime): StreamedResponse
    {
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->download($path, $name, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * A display-safe file name: no path, no control characters, bounded length.
     */
    public static function cleanName(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $clean = (string) preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/u', '', $base);
        $clean = trim($clean);

        return $clean === '' ? 'attachment' : Str::limit($clean, 120, '');
    }
}
