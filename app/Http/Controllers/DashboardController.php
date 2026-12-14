<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Health\SystemHealth;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(SystemHealth $health): Response
    {
        return Inertia::render('app/Dashboard', [
            'system' => $health->report(),
        ]);
    }
}
