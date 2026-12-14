<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Health\SystemHealth;
use Illuminate\Http\JsonResponse;

/**
 * Point de contrôle technique : 200 si tous les services répondent, 503 sinon.
 */
final class HealthController extends Controller
{
    public function __invoke(SystemHealth $health): JsonResponse
    {
        $report = $health->report();

        return response()->json(
            [
                'status' => $report['healthy'] ? 'ok' : 'degraded',
                'services' => collect($report['checks'])->mapWithKeys(
                    fn (array $check): array => [$check['key'] => $check['healthy'] ? 'ok' : 'down'],
                ),
            ],
            $report['healthy'] ? 200 : 503,
        );
    }
}
