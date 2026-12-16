<?php

declare(strict_types=1);

namespace App\Domain\Platform;

/** Libellés français des actions journalisées. */
final class ActivityLabels
{
    private const array LABELS = [
        'auth.login' => 'Connexion',
        'auth.logout' => 'Déconnexion',
        'auth.registered' => 'Inscription',
        'auth.password_reset' => 'Mot de passe réinitialisé',
        'organization.created' => 'Organisation créée',
        'organization.updated' => 'Organisation modifiée',
        'organization.archived' => 'Organisation archivée',
        'organization.settings_updated' => 'Paramètres d\'organisation modifiés',
        'organization.suspended' => 'Organisation suspendue',
        'organization.reactivated' => 'Organisation réactivée',
        'organization.exported' => 'Export des organisations',
        'establishment.created' => 'Établissement créé',
        'establishment.updated' => 'Établissement modifié',
        'establishment.hours_updated' => 'Horaires modifiés',
        'invitation.sent' => 'Invitation envoyée',
        'invitation.accepted' => 'Invitation acceptée',
        'invitation.resent' => 'Invitation renvoyée',
        'invitation.revoked' => 'Invitation annulée',
        'membership.assigned' => 'Affectation ajoutée',
        'membership.unassigned' => 'Affectation retirée',
        'membership.updated' => 'Rôle modifié',
        'membership.deactivated' => 'Collaborateur désactivé',
        'membership.reactivated' => 'Collaborateur réactivé',
        'profile.updated' => 'Profil modifié',
        'profile.password_changed' => 'Mot de passe modifié',
        'platform.2fa.enabled' => 'Double authentification activée',
        'platform.2fa.passed' => 'Double authentification validée',
        'platform.2fa.failed' => 'Code de double authentification refusé',
        'platform.2fa.recovery_code_used' => 'Code de secours utilisé',
        'platform.2fa.recovery_codes_regenerated' => 'Codes de secours régénérés',
        'platform.admin_created' => 'Administrateur de plateforme créé',
        'platform.admin_granted' => 'Rôle administrateur de plateforme attribué',
        'platform.admin_revoked' => 'Rôle administrateur de plateforme retiré',
        'platform.settings_updated' => 'Paramètres de la plateforme modifiés',
        'platform.maintenance_enabled' => 'Maintenance activée',
        'platform.maintenance_disabled' => 'Maintenance désactivée',
        'platform.smtp_updated' => 'Configuration SMTP modifiée',
        'platform.smtp_tested' => 'Test SMTP',
        'user.suspended' => 'Compte suspendu',
        'user.reactivated' => 'Compte réactivé',
        'user.sessions_revoked' => 'Sessions révoquées',
        'user.password_reset_sent' => 'Lien de réinitialisation envoyé',
        'plan.created' => 'Offre créée',
        'plan.updated' => 'Offre modifiée',
        'subscription.assigned' => 'Abonnement attribué',
        'subscription.renewed' => 'Abonnement renouvelé',
        'subscription.suspended' => 'Abonnement suspendu',
        'subscription.reactivated' => 'Abonnement réactivé',
        'subscription.canceled' => 'Abonnement résilié',
        'subscription.plan_changed' => 'Changement d\'offre',
        'subscription.trial_ended' => 'Fin de période d\'essai',
        'subscription.period_ended' => 'Fin de période',
        'subscription.expired' => 'Abonnement expiré',
        'site.draft_saved' => 'Brouillon du site enregistré',
        'site.published' => 'Site publié',
        'site.restored' => 'Version du site restaurée',
        'site.draft_discarded' => 'Brouillon du site abandonné',
        'site.media_uploaded' => 'Média ajouté',
        'site.media_deleted' => 'Média supprimé',
        'integration.configured' => 'Intégration configurée',
        'integration.revoked' => 'Intégration révoquée',
        'support.access_granted' => 'Accès support ouvert',
        'support.access_revoked' => 'Accès support révoqué',
        'support.access_viewed' => 'Consultation sous accès support',
    ];

    public static function label(string $action): string
    {
        return self::LABELS[$action] ?? $action;
    }
}
