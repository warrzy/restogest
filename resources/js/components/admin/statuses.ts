export type Tone = 'success' | 'warning' | 'danger' | 'info' | 'neutral';

/** Teinte des badges par statut métier (abonnements, organisations, comptes, intégrations, e-mails). */
const TONES: Record<string, Tone> = {
    active: 'success',
    sent: 'success',
    published: 'success',
    trialing: 'info',
    pending: 'info',
    sending: 'info',
    draft: 'info',
    past_due: 'warning',
    unverified: 'warning',
    suspended: 'danger',
    failed: 'danger',
    error: 'danger',
    expired: 'neutral',
    canceled: 'neutral',
    archived: 'neutral',
    revoked: 'neutral',
    inactive: 'neutral',
};

export function toneOf(status: string | null | undefined): Tone {
    return (status && TONES[status]) || 'neutral';
}

export const ACCOUNT_LABELS: Record<string, string> = {
    active: 'Actif',
    suspended: 'Suspendu',
    unverified: 'Non vérifié',
};
export const INTEGRATION_LABELS: Record<string, string> = {
    inactive: 'Inactif',
    pending: 'En attente',
    active: 'Actif',
    error: 'Erreur',
    revoked: 'Révoqué',
};
export const MAIL_LABELS: Record<string, string> = { sending: 'En cours', sent: 'Envoyé', failed: 'Échec' };
