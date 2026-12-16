<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

/**
 * Permissions granulaires. Source de vérité synchronisée vers la table
 * `permissions` (SyncAccessControl). Les permissions des modules futurs sont
 * déclarées pour la matrice mais ne donnent accès à aucune fonctionnalité tant
 * que le module n'existe pas.
 */
enum Permission: string
{
    case OrganizationView = 'organization.view';
    case OrganizationUpdate = 'organization.update';
    case OrganizationArchive = 'organization.archive';
    case EstablishmentView = 'establishment.view';
    case EstablishmentCreate = 'establishment.create';
    case EstablishmentUpdate = 'establishment.update';
    case EstablishmentArchive = 'establishment.archive';
    case EmployeeView = 'employee.view';
    case EmployeeInvite = 'employee.invite';
    case EmployeeUpdate = 'employee.update';
    case EmployeeDeactivate = 'employee.deactivate';
    case RoleView = 'role.view';
    case RoleAssign = 'role.assign';
    case AuditView = 'audit.view';
    case CatalogView = 'catalog.view';
    case CatalogManage = 'catalog.manage';
    case TaxManage = 'tax.manage';
    case OrderCreate = 'order.create';
    case OrderCancel = 'order.cancel';
    case PaymentCreate = 'payment.create';
    case PaymentRefund = 'payment.refund';
    case CashOpen = 'cash.open';
    case CashClose = 'cash.close';
    case KitchenView = 'kitchen.view';
    case InventoryManage = 'inventory.manage';
    case DeliveryHandle = 'delivery.handle';
    case ReportView = 'report.view';
    case AccountingExport = 'accounting.export';

    public function group(): string
    {
        return explode('.', $this->value)[0];
    }

    public function label(): string
    {
        return match ($this) {
            self::OrganizationView => "Consulter l'organisation",
            self::OrganizationUpdate => "Modifier l'organisation",
            self::OrganizationArchive => "Archiver l'organisation",
            self::EstablishmentView => 'Consulter les établissements',
            self::EstablishmentCreate => 'Créer un établissement',
            self::EstablishmentUpdate => 'Modifier un établissement',
            self::EstablishmentArchive => 'Activer ou désactiver un établissement',
            self::EmployeeView => 'Consulter les collaborateurs',
            self::EmployeeInvite => 'Inviter des collaborateurs',
            self::EmployeeUpdate => 'Modifier les affectations des collaborateurs',
            self::EmployeeDeactivate => 'Désactiver des collaborateurs',
            self::RoleView => 'Consulter les rôles et permissions',
            self::RoleAssign => 'Attribuer des rôles',
            self::AuditView => "Consulter le journal d'audit",
            self::CatalogView => 'Consulter le catalogue',
            self::CatalogManage => 'Gérer le catalogue',
            self::TaxManage => 'Gérer les taux de taxe',
            self::OrderCreate => 'Créer des commandes',
            self::OrderCancel => 'Annuler des commandes',
            self::PaymentCreate => 'Encaisser',
            self::PaymentRefund => 'Rembourser',
            self::CashOpen => 'Ouvrir une caisse',
            self::CashClose => 'Clôturer une caisse',
            self::KitchenView => "Accéder à l'écran cuisine",
            self::InventoryManage => 'Gérer les stocks',
            self::DeliveryHandle => 'Effectuer des livraisons',
            self::ReportView => 'Consulter les rapports',
            self::AccountingExport => 'Exporter la comptabilité',
        };
    }

    public static function groupLabel(string $group): string
    {
        return match ($group) {
            'organization' => 'Organisation',
            'establishment' => 'Établissements',
            'employee' => 'Collaborateurs',
            'role' => 'Rôles',
            'audit' => 'Audit',
            'catalog' => 'Catalogue',
            'tax' => 'Fiscalité',
            'order' => 'Commandes',
            'payment' => 'Paiements',
            'cash' => 'Caisse',
            'kitchen' => 'Cuisine',
            'inventory' => 'Stocks',
            'delivery' => 'Livraison',
            'report' => 'Rapports',
            'accounting' => 'Comptabilité',
            default => $group,
        };
    }
}
