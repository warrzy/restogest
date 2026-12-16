import { describe, expect, it } from 'vitest';

import { isNavItemActive, navigation, visibleNavigation } from '@/config/navigation';

const items = navigation.flatMap((section) => section.items);

describe('configuration de la navigation', () => {
    it('utilise des clés et des liens uniques', () => {
        expect(new Set(items.map((item) => item.key)).size).toBe(items.length);
        expect(new Set(items.map((item) => item.href)).size).toBe(items.length);
    });

    it("n'active que les modules livrés", () => {
        const available = items.filter((item) => item.status === 'available').map((item) => item.key);
        expect(available).toEqual([
            'dashboard',
            'catalog',
            'organization',
            'establishments',
            'members',
            'roles',
            'settings',
        ]);
    });

    it('protège le catalogue par la permission de consultation', () => {
        expect(items.find((item) => item.key === 'catalog')?.permission).toBe('catalog.view');
    });

    it('rattache chaque entrée à un domaine documenté', () => {
        const domains = [
            'Identity',
            'Tenancy',
            'Restaurants',
            'Catalog',
            'Sales',
            'Payments',
            'CashRegister',
            'Dining',
            'Kitchen',
            'Inventory',
            'Purchasing',
            'Customers',
            'Reservations',
            'Accounting',
            'Reporting',
            'Subscriptions',
            'Notifications',
            'Audit',
        ];
        for (const item of items) {
            expect(domains).toContain(item.domain);
            expect(item.href.startsWith('/app')).toBe(true);
        }
    });
});

describe('visibleNavigation', () => {
    it('masque les entrées dont la permission manque', () => {
        const keys = visibleNavigation(navigation, ['establishment.view'])
            .flatMap((s) => s.items)
            .map((i) => i.key);
        expect(keys).toContain('establishments');
        expect(keys).not.toContain('members');
        expect(keys).not.toContain('roles');
        expect(keys).toContain('dashboard');
    });

    it('affiche toute l’administration au propriétaire', () => {
        const all = ['organization.view', 'establishment.view', 'employee.view', 'role.view'];
        const admin = visibleNavigation(navigation, all).find((s) => s.key === 'admin');
        expect(admin?.items.map((i) => i.key)).toEqual([
            'organization',
            'establishments',
            'members',
            'roles',
            'settings',
        ]);
    });

    it('conserve les modules à venir (désactivés) pour tous', () => {
        const keys = visibleNavigation(navigation, [])
            .flatMap((s) => s.items)
            .map((i) => i.key);
        expect(keys).toContain('pos');
        expect(keys).toContain('accounting');
    });
});

describe('isNavItemActive', () => {
    it('active le tableau de bord uniquement sur correspondance exacte', () => {
        expect(isNavItemActive({ href: '/app' }, '/app')).toBe(true);
        expect(isNavItemActive({ href: '/app' }, '/app/')).toBe(true);
        expect(isNavItemActive({ href: '/app' }, '/app?onglet=1')).toBe(true);
        expect(isNavItemActive({ href: '/app' }, '/app/caisse')).toBe(false);
    });

    it('active une section pour ses sous-pages', () => {
        expect(isNavItemActive({ href: '/app/caisse' }, '/app/caisse/ticket/12')).toBe(true);
        expect(isNavItemActive({ href: '/app/caisse' }, '/app/caisses')).toBe(false);
    });
});
