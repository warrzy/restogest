<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Support\Mail\DevMailboxTransport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

/**
 * Boîte aux lettres de développement. Routes enregistrées uniquement en
 * environnement local ou testing (routes/web.php).
 */
final class MailboxController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $to = strtolower((string) $request->query('to', ''));

        $messages = collect(File::glob(DevMailboxTransport::directory().'/*.json'))
            ->sortDesc()
            ->map(fn (string $path): array => (array) json_decode((string) File::get($path), true))
            ->filter(fn (array $m): bool => $to === '' || in_array($to, (array) ($m['to'] ?? []), true))
            ->take(50)
            ->map(fn (array $m): array => collect($m)->except('html')->all())
            ->values();

        return response()->json(['messages' => $messages]);
    }

    public function show(string $id): Response
    {
        abort_unless(preg_match('/^[0-9]{17}-[a-z0-9]{6}$/', $id) === 1, 404);
        $path = DevMailboxTransport::directory()."/{$id}.json";
        abort_unless(File::exists($path), 404);

        /** @var array{html?: string} $message */
        $message = (array) json_decode((string) File::get($path), true);

        return response($message['html'] ?? '', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
