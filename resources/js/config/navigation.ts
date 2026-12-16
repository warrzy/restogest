import type { LucideIcon } from '@lucide/vue';
import {
    BarChart3,
    Boxes,
    Building2,
    ChefHat,
    ClipboardList,
    Contact,
    Landmark,
    LayoutDashboard,
    Receipt,
    Settings,
    ShieldCheck,
    ShoppingCart,
    Truck,
    Armchair,
    UtensilsCrossed,
    Users,
    Wallet,
} from '@lucide/vue';

/**
 * Statut d'une entrée de navigation :
 * - available : module livré ;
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
    /** Permission requise pour afficher l'entrée (contrôlée aussi côté serveur). */
    permission?: string;
}

export interface NavSection {
    key: string;
    label: string;
    items: NavItem[];
}

export const navigation: NavSection[] = [
    {
        key: 'home',
        label: 'Tableau de bord',
        items: [
            {
                key: 'dashboard',
                label: 'Tableau de bord',
                href: '/app',
                icon: LayoutDashboard,
                domain: 'Reporting',
                status: 'available',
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
                key: 'orders',
                label: 'Commandes',
                href: '/app/commandes',
                icon: ClipboardList,
                domain: 'Sales',
                status: 'planned',
            },
            {
                key: 'tables',
                label: 'Tables',
                href: '/app/tables',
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
        ],
    },
    {
        key: 'management',
        label: 'Gestion',
        items: [
            {
                key: 'catalog',
                label: 'Catalogue',
                href: '/app/catalogue',
                icon: UtensilsCrossed,
                domain: 'Catalog',
                status: 'available',
                permission: 'catalog.view',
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
                icon: Truck,
                domain: 'Purchasing',
                status: 'planned',
            },
            {
                key: 'customers',
                label: 'Clients',
                href: '/app/clients',
                icon: Contact,
                domain: 'Customers',
                status: 'planned',
            },
        ],
    },
    {
        key: 'finance',
        label: 'Finances',
        items: [
            {
                key: 'expenses',
                label: 'Dépenses',
                href: '/app/depenses',
                icon: Wallet,
                domain: 'Accounting',
                status: 'planned',
            },
            {
                key: 'reports',
                label: 'Rapports',
                href: '/app/rapports',
                icon: BarChart3,
                domain: 'Reporting',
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
                key: 'organization',
                label: 'Organisation',
                href: '/app/organisation',
                icon: Receipt,
                domain: 'Tenancy',
                status: 'available',
                permission: 'organization.view',
            },
            {
                key: 'establishments',
                label: 'Établissements',
                href: '/app/etablissements',
                icon: Building2,
                domain: 'Restaurants',
                status: 'available',
                permission: 'establishment.view',
            },
            {
                key: 'members',
                label: 'Collaborateurs',
                href: '/app/collaborateurs',
                icon: Users,
                domain: 'Identity',
                status: 'available',
                permission: 'employee.view',
            },
            {
                key: 'roles',
                label: 'Rôles et permissions',
                href: '/app/roles',
                icon: ShieldCheck,
                domain: 'Identity',
                status: 'available',
                permission: 'role.view',
            },
            {
                key: 'settings',
                label: 'Paramètres',
                href: '/app/parametres',
                icon: Settings,
                domain: 'Tenancy',
                status: 'available',
                permission: 'organization.view',
            },
        ],
    },
];

/** Filtre la navigation selon les permissions (affichage uniquement ; le serveur reste l'autorité). */
export function visibleNavigation(sections: NavSection[], permissions: readonly string[]): NavSection[] {
    return sections
        .map((section) => ({
            ...section,
            items: section.items.filter((item) => !item.permission || permissions.includes(item.permission)),
        }))
        .filter((section) => section.items.length > 0);
}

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
