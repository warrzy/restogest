import { describe, expect, it } from 'vitest';

import { isNavItemActive, navigation } from '@/config/navigation';

const items = navigation.flatMap((section) => section.items);

describe('configuration de la navigation', () => {
    it('utilise des clés et des liens uniques', () => {
        expect(new Set(items.map((item) => item.key)).size).toBe(items.length);
        expect(new Set(items.map((item) => item.href)).size).toBe(items.length);
    });

    it("n'active que les modules livrés", () => {
        const available = items.filter((item) => item.status === 'available').map((item) => item.key);
        expect(available).toEqual(['dashboard']);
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
