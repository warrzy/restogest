<?php

declare(strict_types=1);

use App\Domain\Billing\Models\Plan;
use App\Domain\Platform\Models\SiteMedia;
use App\Domain\Platform\Models\SiteRevision;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('enregistre un brouillon invisible du public puis le publie sur la page d\'accueil', function (): void {
    $admin = platformAdmin();
    $home = ['hero_title' => 'Votre maquis, piloté depuis votre téléphone.', 'hero_text' => 'Texte du hero.', 'primary_cta_label' => 'Essayer', 'secondary_cta_label' => 'Découvrir', 'show_ticket' => true, 'hero_media' => null];

    asPlatformAdmin($admin)->put('/super-admin/site/sections/home', $home)->assertSessionHasNoErrors();
    $this->get('/')->assertInertia(fn (Assert $p) => $p->component('Welcome')
        ->where('site.home.hero_title', 'Du maquis au groupe de restaurants, tout votre service en un seul endroit.'));

    asPlatformAdmin($admin)->get('/super-admin/site/apercu')->assertInertia(fn (Assert $p) => $p->where('preview', true)
        ->where('site.home.hero_title', 'Votre maquis, piloté depuis votre téléphone.'));

    asPlatformAdmin($admin)->post('/super-admin/site/publier', ['label' => 'Nouvelle accroche'])->assertSessionHasNoErrors();
    $this->get('/')->assertInertia(fn (Assert $p) => $p->where('site.home.hero_title', 'Votre maquis, piloté depuis votre téléphone.')->where('preview', false));
    expect(SiteRevision::query()->where('status', 'published')->count())->toBe(1);
});

it('restaure une version précédente dans le brouillon', function (): void {
    $admin = platformAdmin();
    $cta = fn (string $label) => ['title' => 'Prêt à commencer ?', 'label' => $label];
    asPlatformAdmin($admin)->put('/super-admin/site/sections/cta', $cta('Version 1'));
    asPlatformAdmin($admin)->post('/super-admin/site/publier');
    $first = SiteRevision::query()->where('status', 'published')->firstOrFail();
    asPlatformAdmin($admin)->put('/super-admin/site/sections/cta', $cta('Version 2'));
    asPlatformAdmin($admin)->post('/super-admin/site/publier');
    expect($first->fresh()?->status)->toBe('archived');

    asPlatformAdmin($admin)->post("/super-admin/site/versions/{$first->id}/restaurer")->assertSessionHasNoErrors();
    asPlatformAdmin($admin)->post('/super-admin/site/publier');
    $this->get('/')->assertInertia(fn (Assert $p) => $p->where('site.cta.label', 'Version 1'));
});

it('affiche les tarifs depuis le module Offres (source unique)', function (): void {
    $plan = Plan::query()->where('code', 'essentiel')->firstOrFail();
    $plan->forceFill(['price_monthly_minor' => 25000])->save();
    Plan::query()->where('code', 'entreprise')->update(['is_public' => false]);

    $this->get('/')->assertInertia(fn (Assert $p) => $p->has('plans', 3)
        ->where('plans.1.code', 'essentiel')->where('plans.1.price_monthly_minor', 25000));
});

it('refuse les faux témoignages, les liens dangereux et les couleurs illisibles', function (): void {
    asPlatformAdmin()->put('/super-admin/site/sections/testimonials', ['title' => 'Avis', 'items' => [['quote' => 'Super', 'author' => 'Awa', 'company' => 'Maquis']]])
        ->assertSessionHasErrors('items.0.consent');
    asPlatformAdmin()->put('/super-admin/site/sections/navigation', ['menu' => [['label' => 'X', 'href' => 'javascript:alert(1)']], 'footer_text' => '', 'footer_links' => []])
        ->assertSessionHasErrors('menu.0.href');
    asPlatformAdmin()->put('/super-admin/site/sections/appearance', ['brand_name' => 'NABA RESTO', 'brand_color' => '#f5d76e', 'accent_color' => '#c2410c'])
        ->assertSessionHasErrors('brand_color');
});

it('téléverse un média, l\'utilise et empêche sa suppression tant qu\'il est référencé', function (): void {
    Storage::fake('public');
    $admin = platformAdmin();
    asPlatformAdmin($admin)->post('/super-admin/site/medias', ['file' => UploadedFile::fake()->image('logo.png', 120, 120), 'alt' => 'Logo'])->assertSessionHasNoErrors();
    $media = SiteMedia::query()->firstOrFail();
    Storage::disk('public')->assertExists($media->path);

    asPlatformAdmin($admin)->put('/super-admin/site/sections/appearance', ['brand_name' => 'NABA RESTO', 'logo_media' => $media->ulid, 'favicon_media' => null, 'brand_color' => '#0b3b2e', 'accent_color' => '#c2410c'])
        ->assertSessionHasNoErrors();
    asPlatformAdmin($admin)->delete("/super-admin/site/medias/{$media->ulid}")->assertSessionHas('error');
    Storage::disk('public')->assertExists($media->path);

    asPlatformAdmin($admin)->post('/super-admin/site/medias', ['file' => UploadedFile::fake()->create('script.svg', 2, 'image/svg+xml')])->assertSessionHasErrors('file');
});

it('publie une page libre en texte brut', function (): void {
    $admin = platformAdmin();
    asPlatformAdmin($admin)->put('/super-admin/site/sections/pages', ['items' => [['slug' => 'mentions-legales', 'title' => 'Mentions légales', 'body' => "<script>x</script>\nÉditeur : ECOM TOUCH", 'published' => true]]])
        ->assertSessionHasNoErrors();
    $this->get('/pages/mentions-legales')->assertNotFound();
    asPlatformAdmin($admin)->post('/super-admin/site/publier');
    $this->get('/pages/mentions-legales')->assertOk()->assertInertia(fn (Assert $p) => $p->component('SitePage')->where('page.title', 'Mentions légales'));
});
