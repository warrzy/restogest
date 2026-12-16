<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Platform\Site\SitePublisher;
use Inertia\Inertia;
use Inertia\Response;

/** Site commercial public, alimenté par le CMS (version publiée) et le module Offres. */
final class SiteController extends Controller
{
    public function __construct(private readonly SitePublisher $publisher) {}

    public function home(): Response
    {
        return Inertia::render('Welcome', [
            'site' => $this->publisher->present($this->publisher->published()),
            'plans' => $this->publisher->publicPlans(),
            'preview' => false,
        ]);
    }

    public function page(string $slug): Response
    {
        $content = $this->publisher->present($this->publisher->published());
        $page = collect((array) $content['pages']['items'])->first(fn ($p): bool => is_array($p) && ($p['slug'] ?? null) === $slug && ($p['published'] ?? false) === true);
        abort_if($page === null, 404);

        return Inertia::render('SitePage', ['site' => $content, 'page' => $page]);
    }
}
