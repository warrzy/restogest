import type { LucideIcon } from '@lucide/vue';
import {
    BarChart3,
    Boxes,
    Building2,
    CalendarClock,
    ChefHat,
    CreditCard,
    LayoutDashboard,
    Landmark,
    ReceiptText,
    ScrollText,
    ShoppingCart,
    UserCog,
    Users,
    UtensilsCrossed,
    Wallet,
    Armchair,
} from '@lucide/vue';

/**
 * Statut d'une entrée de navigation :
 * - available : module livré, lien actif ;
 * - planned   : module prévu à la feuille de route (docs/ROADMAP.md), affiché désactivé.
 */
export type NavStatus = 'available' | 'planned';

export interface NavItem {
    key: string;
    label: string;
    href: string;
    icon: LucideIcon;
    /** Domaine fonctionnel correspondant (docs/ARCHITECTURE.md). */
    domain: string;
    status: NavStatus;
}

export interface NavSection {
    key: string;
    label: string;
    items: NavItem[];
}

export const navigation: NavSection[] = [
    {
        key: 'pilotage',
        label: 'Pilotage',
        items: [
            {
                key: 'dashboard',
                label: 'Tableau de bord',
                href: '/app',
                icon: LayoutDashboard,
                domain: 'Reporting',
                status: 'available',
            },
            {
                key: 'reports',
                label: 'Rapports',
                href: '/app/rapports',
                icon: BarChart3,
                domain: 'Reporting',
                status: 'planned',
            },
        ],
    },
    {
        key: 'operations',
        label: 'Opérations',
        items: [
            {
                key: 'pos',
                label: 'Caisse',
                href: '/app/caisse',
                icon: ShoppingCart,
                domain: 'Sales',
                status: 'planned',
            },
            {
                key: 'dining',
                label: 'Salle et tables',
                href: '/app/salle',
                icon: Armchair,
                domain: 'Dining',
                status: 'planned',
            },
            {
                key: 'kitchen',
                label: 'Cuisine',
                href: '/app/cuisine',
                icon: ChefHat,
                domain: 'Kitchen',
                status: 'planned',
            },
            {
                key: 'reservations',
                label: 'Réservations',
                href: '/app/reservations',
                icon: CalendarClock,
                domain: 'Reservations',
                status: 'planned',
            },
        ],
    },
    {
        key: 'catalog',
        label: 'Carte et stocks',
        items: [
            {
                key: 'catalog',
                label: 'Menus et produits',
                href: '/app/carte',
                icon: UtensilsCrossed,
                domain: 'Catalog',
                status: 'planned',
            },
            {
                key: 'inventory',
                label: 'Stocks',
                href: '/app/stocks',
                icon: Boxes,
                domain: 'Inventory',
                status: 'planned',
            },
            {
                key: 'purchasing',
                label: 'Achats',
                href: '/app/achats',
                icon: ReceiptText,
                domain: 'Purchasing',
                status: 'planned',
            },
        ],
    },
    {
        key: 'finance',
        label: 'Clients et finances',
        items: [
            {
                key: 'customers',
                label: 'Clients',
                href: '/app/clients',
                icon: Users,
                domain: 'Customers',
                status: 'planned',
            },
            {
                key: 'payments',
                label: 'Paiements',
                href: '/app/paiements',
                icon: CreditCard,
                domain: 'Payments',
                status: 'planned',
            },
            {
                key: 'cash-register',
                label: 'Clôtures de caisse',
                href: '/app/clotures',
                icon: Wallet,
                domain: 'CashRegister',
                status: 'planned',
            },
            {
                key: 'accounting',
                label: 'Comptabilité',
                href: '/app/comptabilite',
                icon: Landmark,
                domain: 'Accounting',
                status: 'planned',
            },
        ],
    },
    {
        key: 'admin',
        label: 'Administration',
        items: [
            {
                key: 'establishments',
                label: 'Établissements',
                href: '/app/etablissements',
                icon: Building2,
                domain: 'Restaurants',
                status: 'planned',
            },
            {
                key: 'users',
                label: 'Utilisateurs',
                href: '/app/utilisateurs',
                icon: UserCog,
                domain: 'Identity',
                status: 'planned',
            },
            {
                key: 'audit',
                label: "Journal d'audit",
                href: '/app/audit',
                icon: ScrollText,
                domain: 'Audit',
                status: 'planned',
            },
        ],
    },
];

/** Normalise une URL (sans query string, hash ni slash final). */
function normalizePath(url: string): string {
    const path = url.split(/[?#]/)[0] ?? '';
    const trimmed = path.replace(/\/+$/, '');

    return trimmed === '' ? '/' : trimmed;
}

/**
 * Indique si une entrée de navigation correspond à l'URL courante.
 * Le tableau de bord (/app) n'est actif que sur correspondance exacte,
 * les autres entrées le sont aussi pour leurs sous-pages.
 */
export function isNavItemActive(item: Pick<NavItem, 'href'>, currentUrl: string): boolean {
    const current = normalizePath(currentUrl);
    const target = normalizePath(item.href);

    if (target === '/app') {
        return current === target;
    }

    return current === target || current.startsWith(`${target}/`);
}
