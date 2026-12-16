/** Formatage d'affichage (montants en unités mineures, dates). Aucun calcul monétaire ici. */

const digitsCache = new Map<string, number>();

/** Nombre de décimales d'une devise selon Intl (XOF : 0, EUR : 2). */
export function currencyDigits(currency: string): number {
    const cached = digitsCache.get(currency);
    if (cached !== undefined) {
        return cached;
    }
    let digits: number;
    try {
        digits =
            new Intl.NumberFormat('fr-FR', { style: 'currency', currency }).resolvedOptions().maximumFractionDigits ??
            2;
    } catch {
        digits = 2;
    }
    digitsCache.set(currency, digits);

    return digits;
}

/** Montant mineur entier → texte, en découpant les chiffres (pas de division flottante). */
export function formatMoney(minor: number | null | undefined, currency: string): string {
    if (minor === null || minor === undefined) {
        return 'Tarif à définir';
    }
    const digits = currencyDigits(currency);
    const negative = minor < 0;
    const raw = String(Math.abs(Math.trunc(minor))).padStart(digits + 1, '0');
    const units = digits > 0 ? raw.slice(0, -digits) : raw;
    const decimals = digits > 0 ? raw.slice(-digits) : '';
    const grouped = units.replace(/\B(?=(\d{3})+(?!\d))/g, '\u202f');
    const label = currency === 'XOF' || currency === 'XAF' ? 'F CFA' : currency;

    return `${negative ? '−' : ''}${grouped}${decimals ? `,${decimals}` : ''} ${label}`;
}

export function formatDate(iso: string | null | undefined, withTime = false): string {
    if (!iso) {
        return '—';
    }
    const date = new Date(iso);

    return withTime
        ? date.toLocaleString('fr-FR', {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
              hour: '2-digit',
              minute: '2-digit',
          })
        : date.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' });
}

/** « il y a 3 h », « il y a 2 j » pour les journaux d'activité. */
export function relativeTime(iso: string, now: Date = new Date()): string {
    const seconds = Math.round((now.getTime() - new Date(iso).getTime()) / 1000);
    const rtf = new Intl.RelativeTimeFormat('fr', { numeric: 'auto' });
    if (Math.abs(seconds) < 60) {
        return rtf.format(-seconds, 'second');
    }
    if (Math.abs(seconds) < 3600) {
        return rtf.format(-Math.round(seconds / 60), 'minute');
    }
    if (Math.abs(seconds) < 86400) {
        return rtf.format(-Math.round(seconds / 3600), 'hour');
    }

    return rtf.format(-Math.round(seconds / 86400), 'day');
}

export function limitLabel(limit: number | null | undefined, unit = ''): string {
    return limit === null || limit === undefined ? 'Illimité' : `${limit.toLocaleString('fr-FR')}${unit}`;
}
