import { describe, expect, it } from 'vitest';

import { formatMoney, limitLabel, relativeTime } from './format';

describe('formatMoney', () => {
    it('affiche le franc CFA sans décimales', () => {
        expect(formatMoney(1500000, 'XOF')).toBe('1\u202f500\u202f000 F CFA');
    });
    it('affiche les centimes sans calcul flottant', () => {
        expect(formatMoney(1250, 'EUR')).toBe('12,50 EUR');
        expect(formatMoney(7, 'EUR')).toBe('0,07 EUR');
    });
    it('signale un tarif non défini', () => {
        expect(formatMoney(null, 'XOF')).toBe('Tarif à définir');
    });
});

describe('limitLabel', () => {
    it('rend une limite nulle « illimitée »', () => {
        expect(limitLabel(null)).toBe('Illimité');
        expect(limitLabel(1000, ' Mo')).toBe('1\u202f000 Mo');
    });
});

describe('relativeTime', () => {
    it('exprime une durée relative en français', () => {
        const now = new Date('2026-12-16T12:00:00Z');
        expect(relativeTime('2026-12-16T09:00:00Z', now)).toBe('il y a 3 heures');
    });
});
