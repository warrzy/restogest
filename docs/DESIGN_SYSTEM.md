# Système de design NABA RESTO

Source unique : `resources/css/app.css` (variables CSS exposées à Tailwind 4
via `@theme inline`). Ne jamais coder une couleur en dur dans un composant.

## Couleurs

| Jeton | Valeur | Usage | Contraste vérifié (WCAG) |
| --- | --- | --- | --- |
| `brand` / `primary` | `#065F46` vert émeraude foncé | Actions principales, marque | 7,68:1 avec blanc |
| `brand-strong` | `#064E3B` | Survol, texte sur fond clair | — |
| `brand-soft` / `accent` | `#ECFDF5` | Fond d'élément actif, pastilles | brand dessus : 7,29:1 |
| `brand-accent` | `#C2410C` orange chaleureux | Mise en avant secondaire (bouton `accent`) | 5,18:1 avec blanc |
| `brand-accent-soft` | `#FFF7ED` | Fond de badge orange | orange dessus : 4,88:1 |
| `background` | `#F5F6F7` gris très clair | Fond d'application | texte : 16,39:1 |
| `card` | `#FFFFFF` | Cartes blanches | — |
| `foreground` | `#111827` | Texte principal | 17,74:1 sur blanc |
| `muted-foreground` | `#4B5563` | Texte secondaire | 7,56:1 sur blanc |
| `brand-night` | `#0B3B2E` émeraude nuit | Fonds forts : navigation, en-tête, hero, pied de page | 12,51:1 avec blanc |
| `brand-gold` | `#E3A72F` mil doré | Décor (bande tissée, logotype sur fond sombre) ; jamais pour du texte sur clair | 5,86:1 sur émeraude nuit |
| `brand-indigo` | `#22304F` indigo | Bloc intégrations, décor | 13,09:1 avec blanc |
| `sidebar` | `= brand-night` | Navigation latérale sombre | — |
| `sidebar-foreground` | `#E6EFE9` | Texte de navigation | 10,65:1 |
| `sidebar-muted` | `#9BB8AB` | Libellés de section, entrées « Bientôt » | 5,86:1 |
| `sidebar-active` | `#145C46` | Entrée active (texte blanc) | 7,93:1 |
| `success` | `#047857` | État positif | 5,48:1 avec blanc |
| `destructive` | `#B91C1C` | Erreurs, suppressions | 6,47:1 avec blanc |

Contrastes calculés avec la formule WCAG 2.x (seuil AA texte normal : 4,5:1).
L'orange vif `#F97316` est exclu pour du texte (contraste insuffisant).

## Typographie

- **Bricolage Grotesque Variable** (`font-display`, auto-hébergée) : titres de
  page, logotype, chiffres clés. Graisses 700–800, approche serrée.
- **Inter Variable** (`font-sans`) : corps et interface, 16px sur mobile.
- Pas de libellés en capitales ; titres en casse de phrase.

## Élément signature : la bande tissée

Utilitaire `weave` : rayures inspirées du Faso Dan Fani (or, terre cuite,
émeraude, indigo). Utilisée en liseré (logo, bas du hero, pied de page, panneau
d'authentification, pages d'erreur), toujours décorative (`aria-hidden`).
Ne pas la multiplier : un liseré par zone au maximum.

## Dimensions

| Jeton | Valeur | Classe Tailwind |
| --- | --- | --- |
| `--layout-sidebar-width` | 16rem | `w-sidebar`, `lg:pl-sidebar` |
| `--layout-topbar-height` | 4rem | `h-topbar` |
| `--layout-touch-target` | 2.75rem (44px) | `min-h-touch` |
| `--radius` | 0.625rem | `rounded-lg` (+ dérivés) |

## Composants

- shadcn-vue (style new-york, Reka UI) dans `resources/js/components/ui` :
  `button`, `card`, `badge`, `sheet`, `separator`. Ajouter les suivants avec
  `npx shadcn-vue@latest add <composant>` (configuration : `components.json`).
- Boutons tactiles : tailles `default` 40px, `lg` 44px, `xl` 56px (caisse).
  Variante `accent` (orange) pour les actions secondaires mises en avant.
- `AppLogo` : pictogramme + nom ; `SidebarNav` : navigation à sections.

## Mise en page

- `AppLayout` : navigation latérale fixe ≥ 1024px ; en dessous, menu en tiroir
  (`Sheet`) ouvert par le bouton de la barre supérieure. Lien d'évitement
  « Aller au contenu ».
- Points de rupture Tailwind par défaut (`sm` 640, `md` 768, `lg` 1024, `xl` 1280).
- Modules non livrés : visibles mais désactivés avec le badge « Bientôt ».

## Principes

Sobriété (pas de dégradés ni d'animations décoratives ; `prefers-reduced-motion`
respecté), focus visible, cibles tactiles ≥ 40px, interface en français.
La future interface de caisse privilégiera : grandes tuiles, saisie minimale,
actions principales en bas d'écran sur tablette, retour visuel immédiat.

## Composants de la phase 1

- Mise en page : `AppLayout` (barre latérale rétractable mémorisée, sélecteur
  d'organisation, fil d'Ariane, sélecteur d'établissement, notifications
  d'invitations, menu utilisateur, bandeau de vérification d'e-mail, barre de
  chargement), `AuthLayout` (pages d'authentification et onboarding).
- Formulaires (`components/form`) : `TextField`, `SelectField`,
  `CheckboxField`, `PhoneField` (indicatif + numéro), `ImageField` (aperçu).
- Application (`components/app`) : `ConfirmDialog` (actions sensibles),
  `FlashMessages`, `PageHeader`, `EmptyState`, `UserAvatar`, `Breadcrumbs`,
  `AccessFields` (rôle + établissements).
- Pages d'erreur 403/404/419/429/500/503 en français (voir KI-009).
