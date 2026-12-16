<?php

declare(strict_types=1);

namespace App\Domain\Platform\Site;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\Models\Plan;
use App\Domain\Platform\Models\SiteMedia;
use App\Domain\Platform\Models\SiteRevision;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cycle brouillon → publication → archive du site commercial, avec
 * historique et restauration. Un seul brouillon et une seule version publiée.
 */
final readonly class SitePublisher
{
    private const string CACHE_KEY = 'site:published:v1';

    public function __construct(private RecordAudit $audit) {}

    /** @return array<string, mixed> */
    public function published(): array
    {
        /** @var array<string, mixed> $content */
        $content = Cache::remember(self::CACHE_KEY, 300, fn (): array => SiteRevision::query()
            ->where('status', 'published')->first()->content ?? []);

        return SiteContent::normalize($content);
    }

    public function draft(): ?SiteRevision
    {
        return SiteRevision::query()->where('status', 'draft')->first();
    }

    /** @return array<string, mixed> */
    public function draftContent(): array
    {
        return SiteContent::normalize($this->draft()->content ?? $this->published());
    }

    /** @param array<string, mixed> $data */
    public function saveSection(string $section, array $data, User $by): SiteRevision
    {
        if ($section === 'appearance') {
            foreach (['brand_color', 'accent_color'] as $key) {
                if (SiteContent::contrast((string) $data[$key], '#ffffff') < 4.5) {
                    throw ValidationException::withMessages([$key => 'Contraste insuffisant avec le texte blanc (minimum 4,5:1). Choisissez une couleur plus foncée.']);
                }
            }
        }

        return DB::transaction(function () use ($section, $data, $by): SiteRevision {
            $draft = SiteRevision::query()->where('status', 'draft')->lockForUpdate()->first()
                ?? new SiteRevision(['status' => 'draft', 'content' => $this->published(), 'created_by' => $by->id]);
            $content = SiteContent::normalize($draft->content ?? []);
            $content[$section] = array_replace($content[$section], $data);
            $draft->content = SiteContent::normalize($content);
            $draft->save();
            $this->audit->handle('site.draft_saved', $by, null, $draft, ['section' => $section]);

            return $draft;
        });
    }

    public function publish(User $by, ?string $label = null): SiteRevision
    {
        return DB::transaction(function () use ($by, $label): SiteRevision {
            $draft = SiteRevision::query()->where('status', 'draft')->lockForUpdate()->first();
            if ($draft === null) {
                throw ValidationException::withMessages(['site' => 'Aucun brouillon à publier.']);
            }
            SiteRevision::query()->where('status', 'published')->update(['status' => 'archived']);
            $draft->fill(['status' => 'published', 'published_at' => now(), 'published_by' => $by->id, 'label' => $label])->save();
            Cache::forget(self::CACHE_KEY);
            $this->audit->handle('site.published', $by, null, $draft);

            return $draft;
        });
    }

    /** Copie une version de l'historique dans le brouillon. */
    public function restore(SiteRevision $revision, User $by): SiteRevision
    {
        return DB::transaction(function () use ($revision, $by): SiteRevision {
            $draft = SiteRevision::query()->where('status', 'draft')->lockForUpdate()->first()
                ?? new SiteRevision(['status' => 'draft', 'created_by' => $by->id]);
            $draft->content = SiteContent::normalize($revision->content);
            $draft->label = 'Restauration de la version n° '.$revision->id;
            $draft->save();
            $this->audit->handle('site.restored', $by, null, $draft, ['from_revision' => $revision->id]);

            return $draft;
        });
    }

    public function discardDraft(User $by): void
    {
        $deleted = SiteRevision::query()->where('status', 'draft')->delete();
        if ($deleted > 0) {
            $this->audit->handle('site.draft_discarded', $by);
        }
    }

    /**
     * Données publiques prêtes à afficher : contenu, médias résolus et offres.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function present(array $content): array
    {
        $mediaKeys = array_filter([
            $content['appearance']['logo_media'] ?? null,
            $content['appearance']['favicon_media'] ?? null,
            $content['home']['hero_media'] ?? null,
            $content['seo']['og_media'] ?? null,
        ]);
        $media = SiteMedia::query()->whereIn('ulid', $mediaKeys)->get()->keyBy('ulid');
        $url = fn (?string $key): ?string => $key !== null && $media->has($key) ? $media[$key]->url() : null;

        $content['media'] = [
            'logo' => $url($content['appearance']['logo_media']),
            'favicon' => $url($content['appearance']['favicon_media']),
            'hero' => $url($content['home']['hero_media']),
            'og' => $url($content['seo']['og_media']),
        ];
        $content['testimonials']['items'] = array_values(array_filter(
            (array) $content['testimonials']['items'],
            fn ($t): bool => is_array($t) && ($t['consent'] ?? false) === true,
        ));

        return $content;
    }

    /** @return list<array<string, mixed>> Offres actives et visibles (source unique des tarifs). */
    public function publicPlans(): array
    {
        return array_values(Plan::query()->where('is_active', true)->where('is_public', true)->ordered()->get()
            ->map(fn (Plan $p): array => [
                'code' => $p->code,
                'name' => $p->name,
                'description' => $p->description,
                'currency' => $p->currency,
                'price_monthly_minor' => $p->price_monthly_minor,
                'price_yearly_minor' => $p->price_yearly_minor,
                'trial_days' => $p->trial_days,
                'limits' => $p->terms()['limits'],
                'features' => $p->features,
            ])->all());
    }
}
