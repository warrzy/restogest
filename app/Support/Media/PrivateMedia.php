<?php

declare(strict_types=1);

namespace App\Support\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers privés (disque « local », hors du dossier public) servis
 * uniquement par des routes autorisées. Les chemins sont cloisonnés par
 * organisation ou par utilisateur.
 */
final class PrivateMedia
{
    public const array IMAGE_RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

    public static function store(UploadedFile $file, string $directory, ?string $previous = null): string
    {
        $path = $file->storeAs($directory, Str::lower((string) Str::ulid()).'.'.$file->extension(), 'local');
        if ($path === false) {
            throw new \RuntimeException("Échec de l'enregistrement du fichier.");
        }
        self::delete($previous);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('local')->delete($path);
        }
    }

    public static function response(?string $path): StreamedResponse
    {
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
