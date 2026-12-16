<?php

declare(strict_types=1);

namespace App\Domain\Platform\Site;

/**
 * Structure et valeurs par défaut du site commercial (CMS). Les valeurs par
 * défaut reprennent la page d'accueil livrée en P2 ; les tarifs ne sont jamais
 * stockés ici (source unique : module Offres).
 */
final class SiteContent
{
    public const array SECTIONS = ['roles', 'features', 'pricing', 'integrations', 'testimonials', 'faq', 'contact', 'cta'];

    public const array SECTION_LABELS = [
        'roles' => 'Pour qui',
        'features' => 'Fonctionnalités',
        'pricing' => 'Tarifs',
        'integrations' => 'Intégrations',
        'testimonials' => 'Témoignages',
        'faq' => 'Questions fréquentes',
        'contact' => 'Contact',
        'cta' => 'Appel final',
    ];

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        return [
            'appearance' => [
                'brand_name' => 'NABA RESTO',
                'logo_media' => null,
                'favicon_media' => null,
                'brand_color' => '#0b3b2e',
                'accent_color' => '#c2410c',
            ],
            'home' => [
                'hero_title' => 'Du maquis au groupe de restaurants, tout votre service en un seul endroit.',
                'hero_text' => 'NABA RESTO réunit vos établissements, votre équipe et bientôt votre caisse, en francs CFA et avec le Mobile Money, sur ordinateur, tablette et téléphone.',
                'primary_cta_label' => 'Créer mon compte',
                'secondary_cta_label' => 'Voir ce qui est disponible',
                'show_ticket' => true,
                'hero_media' => null,
            ],
            'roles' => [
                'title' => 'Chacun voit ce dont il a besoin, rien de plus.',
                'text' => 'Les droits sont attribués par rôle et par établissement. Un caissier de Koulouba ne voit pas la caisse de Bobo-Dioulasso.',
                'items' => [
                    ['name' => 'Propriétaire', 'text' => 'Tous vos établissements, vos équipes et leurs droits, depuis un seul compte. Vous décidez qui voit quoi.'],
                    ['name' => "Responsable d'établissement", 'text' => 'Les horaires, les fermetures, les services et l’équipe de vos sites, sans accès aux autres.'],
                    ['name' => 'Caissier et serveur', 'text' => 'Uniquement les écrans utiles au service, sur tablette ou téléphone, avec des boutons pensés pour le tactile.'],
                    ['name' => 'Comptable', 'text' => 'Les rapports et les exports, sans pouvoir modifier l’exploitation.'],
                ],
            ],
            'features' => [
                'title' => "Ce que vous pouvez faire aujourd'hui, et ce qui arrive.",
                'available' => [
                    'Création du compte et de l’organisation en cinq étapes',
                    'Plusieurs restaurants et établissements par organisation',
                    'Invitation des collaborateurs et neuf rôles prêts à l’emploi',
                    'Horaires d’ouverture, jours de fermeture et services par site',
                    'Données de chaque organisation strictement séparées',
                ],
                'upcoming' => [
                    'Caisse tactile en francs CFA, paiements Mobile Money et mixtes',
                    'Commandes, tables et écran cuisine',
                    'Catalogue, menus QR code et stocks',
                    'Fonctionnement hors connexion',
                    'Liaison avec KORI CAISSE, NABA TRANS et WAGESSE',
                ],
            ],
            'pricing' => [
                'title' => 'Des offres pour chaque taille d’établissement.',
                'text' => 'Toutes les offres commencent par une période d’essai. Les tarifs affichés proviennent directement de notre catalogue.',
            ],
            'integrations' => [
                'title' => 'Conçu pour se connecter à vos outils.',
                'text' => "NABA RESTO est construit autour d'une API. Les liaisons avec KORI CAISSE, NABA TRANS et WAGESSE, ainsi qu'avec les opérateurs Mobile Money, sont prévues dans la feuille de route ; aucune n'est encore active.",
                'items' => ['KORI CAISSE', 'NABA TRANS', 'WAGESSE', 'Mobile Money', 'Imprimantes de tickets'],
            ],
            'testimonials' => ['title' => 'Ils utilisent NABA RESTO.', 'items' => []],
            'faq' => [
                'title' => 'Questions fréquentes',
                'items' => [
                    ['question' => 'Mes données sont-elles séparées de celles des autres restaurants ?', 'answer' => 'Oui. Chaque organisation est isolée et chaque accès est vérifié côté serveur.'],
                    ['question' => 'Puis-je gérer plusieurs établissements ?', 'answer' => 'Oui, selon votre offre : un même compte peut gérer plusieurs restaurants et sites.'],
                    ['question' => 'Le logiciel est-il certifié fiscalement ?', 'answer' => 'Pas à ce jour. NABA RESTO est en développement et ne revendique aucune certification fiscale.'],
                ],
            ],
            'contact' => [
                'title' => 'Parlons de votre restaurant.',
                'email' => null,
                'phone' => null,
                'whatsapp' => null,
                'address' => null,
                'socials' => ['facebook' => null, 'instagram' => null, 'linkedin' => null, 'tiktok' => null, 'x' => null],
            ],
            'cta' => [
                'title' => 'Créez votre organisation et votre premier établissement en quelques minutes.',
                'label' => 'Créer mon compte',
            ],
            'pages' => ['items' => []],
            'seo' => [
                'title' => 'Logiciel de gestion pour restaurants et maquis',
                'description' => 'NABA RESTO : établissements, équipes et bientôt caisse tactile en francs CFA et Mobile Money, pour les restaurants d’Afrique de l’Ouest.',
                'og_media' => null,
                'indexable' => true,
            ],
            'navigation' => [
                'menu' => [
                    ['label' => 'Pour qui', 'href' => '#metiers'],
                    ['label' => 'Fonctionnalités', 'href' => '#fonctionnalites'],
                    ['label' => 'Tarifs', 'href' => '#tarifs'],
                    ['label' => 'Intégrations', 'href' => '#integrations'],
                ],
                'footer_text' => 'Logiciel en développement, sans certification fiscale à ce jour.',
                'footer_links' => [],
            ],
            'layout' => [
                'order' => self::SECTIONS,
                'hidden' => ['testimonials', 'contact'],
            ],
        ];
    }

    /**
     * Fusionne un contenu stocké avec les valeurs par défaut (sections et clés
     * manquantes complétées, clés inconnues ignorées).
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function normalize(array $content): array
    {
        $out = [];
        foreach (self::defaults() as $section => $defaults) {
            $stored = is_array($content[$section] ?? null) ? $content[$section] : [];
            $out[$section] = array_replace($defaults, array_intersect_key($stored, $defaults));
        }
        $order = array_values(array_filter((array) $out['layout']['order'], fn ($s) => in_array($s, self::SECTIONS, true)));
        $out['layout']['order'] = array_values(array_unique([...$order, ...self::SECTIONS]));

        return $out;
    }

    /** Lien sûr : ancre, chemin relatif, mailto/tel ou https. */
    public const string LINK_PATTERN = '/^(#[A-Za-z0-9_-]+|\/[A-Za-z0-9\/_.#?=&-]*|https:\/\/[^\s"<>]+|mailto:[^\s"<>]+|tel:\+?[0-9 ]+)$/';

    /** @return array<string, list<mixed>> */
    public static function rules(string $section): array
    {
        $text = fn (int $max, bool $required = true): array => [$required ? 'required' : 'nullable', 'string', "max:{$max}"];
        $link = ['required', 'string', 'max:255', 'regex:'.self::LINK_PATTERN];
        $media = ['nullable', 'string', 'exists:site_media,ulid'];
        $color = ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return match ($section) {
            'appearance' => ['brand_name' => $text(60), 'logo_media' => $media, 'favicon_media' => $media, 'brand_color' => $color, 'accent_color' => $color],
            'home' => ['hero_title' => $text(160), 'hero_text' => $text(400), 'primary_cta_label' => $text(40), 'secondary_cta_label' => $text(40), 'show_ticket' => ['boolean'], 'hero_media' => $media],
            'roles' => ['title' => $text(120), 'text' => $text(400), 'items' => ['array', 'max:8'], 'items.*.name' => $text(60), 'items.*.text' => $text(300)],
            'features' => ['title' => $text(120), 'available' => ['array', 'max:12'], 'available.*' => $text(140), 'upcoming' => ['array', 'max:12'], 'upcoming.*' => $text(140)],
            'pricing' => ['title' => $text(120), 'text' => $text(300, false)],
            'integrations' => ['title' => $text(120), 'text' => $text(500), 'items' => ['array', 'max:12'], 'items.*' => $text(40)],
            'testimonials' => [
                'title' => $text(120), 'items' => ['array', 'max:12'], 'items.*.quote' => $text(500), 'items.*.author' => $text(80),
                'items.*.role' => $text(80, false), 'items.*.company' => $text(100), 'items.*.consent' => ['accepted'],
            ],
            'faq' => ['title' => $text(120), 'items' => ['array', 'max:20'], 'items.*.question' => $text(200), 'items.*.answer' => $text(1000)],
            'contact' => [
                'title' => $text(120), 'email' => ['nullable', 'email:rfc', 'max:255'], 'phone' => $text(32, false), 'whatsapp' => $text(32, false),
                'address' => $text(255, false), 'socials' => ['array'], 'socials.*' => ['nullable', 'string', 'max:255', 'regex:/^https:\/\/[^\s"<>]+$/'],
            ],
            'cta' => ['title' => $text(160), 'label' => $text(40)],
            'pages' => [
                'items' => ['array', 'max:20'], 'items.*.slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'distinct'],
                'items.*.title' => $text(120), 'items.*.body' => $text(20000), 'items.*.published' => ['boolean'],
            ],
            'seo' => ['title' => $text(70), 'description' => $text(170), 'og_media' => $media, 'indexable' => ['boolean']],
            'navigation' => [
                'menu' => ['array', 'max:8'], 'menu.*.label' => $text(40), 'menu.*.href' => $link,
                'footer_text' => $text(300, false), 'footer_links' => ['array', 'max:10'], 'footer_links.*.label' => $text(40), 'footer_links.*.href' => $link,
            ],
            'layout' => ['order' => ['required', 'array'], 'order.*' => ['string', 'in:'.implode(',', self::SECTIONS)], 'hidden' => ['array'], 'hidden.*' => ['string', 'in:'.implode(',', self::SECTIONS)]],
            default => throw new \InvalidArgumentException("Section inconnue : {$section}"),
        };
    }

    /** Ratio de contraste WCAG entre deux couleurs hexadécimales. */
    public static function contrast(string $a, string $b): float
    {
        $lum = function (string $hex): float {
            $c = array_map(fn (string $h): float => hexdec($h) / 255, str_split(ltrim($hex, '#'), 2));
            $c = array_map(fn (float $x): float => $x <= 0.03928 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4, $c);

            return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
        };
        [$l1, $l2] = [$lum($a), $lum($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }
}
