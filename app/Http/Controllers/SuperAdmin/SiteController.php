<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\Models\SiteMedia;
use App\Domain\Platform\Models\SiteRevision;
use App\Domain\Platform\Site\SiteContent;
use App\Domain\Platform\Site\SitePublisher;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

final class SiteController extends Controller
{
    /** Sous-menus du module « Site internet » → sections du contenu. */
    public const array PAGES = [
        'apparence' => ['label' => 'Apparence', 'sections' => ['appearance']],
        'accueil' => ['label' => 'Page d\'accueil', 'sections' => ['home', 'roles', 'cta']],
        'fonctionnalites' => ['label' => 'Fonctionnalités', 'sections' => ['features', 'integrations']],
        'tarifs' => ['label' => 'Tarifs', 'sections' => ['pricing']],
        'temoignages' => ['label' => 'Témoignages', 'sections' => ['testimonials']],
        'faq' => ['label' => 'Questions fréquentes', 'sections' => ['faq']],
        'contact' => ['label' => 'Contact', 'sections' => ['contact']],
        'pages' => ['label' => 'Pages', 'sections' => ['pages']],
        'medias' => ['label' => 'Médias', 'sections' => []],
        'seo' => ['label' => 'Référencement SEO', 'sections' => ['seo']],
        'navigation' => ['label' => 'Menu et pied de page', 'sections' => ['navigation', 'layout']],
        'historique' => ['label' => 'Historique', 'sections' => []],
    ];

    public function __construct(private readonly SitePublisher $publisher) {}

    public function edit(string $page = 'apparence'): Response
    {
        abort_unless(isset(self::PAGES[$page]), 404);
        $draft = $this->publisher->draft();
        $published = SiteRevision::query()->where('status', 'published')->first();

        return Inertia::render('super-admin/site/Edit', [
            'page' => $page,
            'pages' => array_map(fn (string $k, array $p): array => ['key' => $k, 'label' => $p['label']], array_keys(self::PAGES), self::PAGES),
            'content' => $this->publisher->draftContent(),
            'sectionLabels' => SiteContent::SECTION_LABELS,
            'state' => [
                'has_draft' => $draft !== null,
                'draft_updated_at' => $draft?->updated_at->toIso8601String(),
                'published_at' => $published?->published_at?->toIso8601String(),
                'published_by' => $published?->publisher?->name,
            ],
            'media' => SiteMedia::query()->latest('id')->get()->map(fn (SiteMedia $m): array => [
                'ulid' => $m->ulid, 'url' => $m->url(), 'name' => $m->original_name, 'alt' => $m->alt, 'size' => $m->size,
                'width' => $m->width, 'height' => $m->height, 'created_at' => $m->created_at->toIso8601String(),
            ])->all(),
            'revisions' => $page === 'historique' ? SiteRevision::query()->with(['author:id,name', 'publisher:id,name'])->latest('id')->limit(50)->get()
                ->map(fn (SiteRevision $r): array => [
                    'id' => $r->id, 'status' => $r->status, 'label' => $r->label, 'author' => $r->author?->name, 'publisher' => $r->publisher?->name,
                    'published_at' => $r->published_at?->toIso8601String(), 'updated_at' => $r->updated_at->toIso8601String(),
                ])->all() : [],
            'plans' => $this->publisher->publicPlans(),
        ]);
    }

    public function update(Request $request, string $section): RedirectResponse
    {
        abort_unless(array_key_exists($section, SiteContent::defaults()) && $section !== 'media', 404);
        $data = $request->validate(SiteContent::rules($section));
        $data = array_intersect_key($data, SiteContent::defaults()[$section]);
        if ($section === 'layout') {
            $data['order'] = array_values(array_unique($data['order']));
        }
        $this->publisher->saveSection($section, $data, $this->user($request));

        return back()->with('success', 'Brouillon enregistré. Prévisualisez puis publiez pour le mettre en ligne.');
    }

    public function preview(): Response
    {
        $content = $this->publisher->present($this->publisher->draftContent());

        return Inertia::render('Welcome', ['site' => $content, 'plans' => $this->publisher->publicPlans(), 'preview' => true]);
    }

    public function publish(Request $request): RedirectResponse
    {
        $label = $request->validate(['label' => ['nullable', 'string', 'max:150']])['label'] ?? null;
        $this->publisher->publish($this->user($request), $label);

        return back()->with('success', 'Site publié. Les visiteurs voient la nouvelle version.');
    }

    public function discard(Request $request): RedirectResponse
    {
        $this->publisher->discardDraft($this->user($request));

        return back()->with('success', 'Brouillon abandonné. Le contenu publié reste inchangé.');
    }

    public function restore(Request $request, SiteRevision $revision): RedirectResponse
    {
        $this->publisher->restore($revision, $this->user($request));

        return redirect()->route('super-admin.site.edit', 'accueil')->with('success', "Version n° {$revision->id} copiée dans le brouillon. Vérifiez puis publiez.");
    }

    public function upload(Request $request, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:4096', 'mimes:png,jpg,jpeg,webp,ico', 'mimetypes:image/png,image/jpeg,image/webp,image/x-icon,image/vnd.microsoft.icon'],
            'alt' => ['nullable', 'string', 'max:255'],
        ]);
        $file = $request->file('file');
        abort_if($file === null || is_array($file), 422);
        $path = $file->store('site', 'public');
        abort_if($path === false, 500, 'Enregistrement impossible.');
        $size = @getimagesize($file->getRealPath());
        $media = SiteMedia::query()->create([
            'path' => $path, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(), 'width' => $size !== false ? $size[0] : null, 'height' => $size !== false ? $size[1] : null,
            'alt' => $data['alt'] ?? null, 'uploaded_by' => $this->user($request)->id,
        ]);
        $audit->handle('site.media_uploaded', $request->user(), null, $media);

        return back()->with('success', 'Image ajoutée à la médiathèque.');
    }

    public function destroyMedia(Request $request, SiteMedia $media, RecordAudit $audit): RedirectResponse
    {
        $used = json_encode([$this->publisher->draftContent(), $this->publisher->published()], JSON_THROW_ON_ERROR);
        if (str_contains($used, $media->ulid)) {
            return back()->with('error', 'Cette image est utilisée par le site (brouillon ou version publiée) : retirez-la avant de la supprimer.');
        }
        Storage::disk('public')->delete($media->path);
        $media->delete();
        $audit->handle('site.media_deleted', $request->user(), null, null, ['path' => $media->path]);

        return back()->with('success', 'Image supprimée.');
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
