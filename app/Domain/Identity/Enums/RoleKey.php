<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

use App\Domain\Identity\Enums\Permission as P;

/**
 * Rôles système attribués dans une organisation (matrice : docs/PERMISSIONS.md).
 * Le super administrateur relève de la plateforme (users.is_platform_admin),
 * pas d'une organisation.
 */
enum RoleKey: string
{
    case Owner = 'owner';
    case OrganizationAdmin = 'org_admin';
    case EstablishmentManager = 'manager';
    case Accountant = 'accountant';
    case Cashier = 'cashier';
    case Waiter = 'waiter';
    case Cook = 'cook';
    case StockKeeper = 'stock_keeper';
    case Courier = 'courier';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::OrganizationAdmin => "Administrateur d'organisation",
            self::EstablishmentManager => "Responsable d'établissement",
            self::Accountant => 'Comptable',
            self::Cashier => 'Caissier',
            self::Waiter => 'Serveur',
            self::Cook => 'Cuisinier',
            self::StockKeeper => 'Gestionnaire de stock',
            self::Courier => 'Livreur',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Owner => "Tous les droits, y compris l'archivage de l'organisation.",
            self::OrganizationAdmin => "Administre l'organisation, ses établissements et ses collaborateurs.",
            self::EstablishmentManager => 'Administre uniquement les établissements qui lui sont affectés.',
            self::Accountant => 'Consulte les rapports et exporte la comptabilité.',
            self::Cashier => 'Encaisse et gère la caisse de ses établissements.',
            self::Waiter => 'Prend les commandes en salle.',
            self::Cook => "Accède à l'écran cuisine.",
            self::StockKeeper => 'Gère les stocks et le catalogue.',
            self::Courier => 'Effectue les livraisons.',
        };
    }

    /** organization : toute l'organisation ; establishment : établissements affectés. */
    public function scope(): string
    {
        return match ($this) {
            self::Owner, self::OrganizationAdmin, self::Accountant => 'organization',
            default => 'establishment',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Owner => 100,
            self::OrganizationAdmin => 90,
            self::EstablishmentManager => 70,
            self::Accountant => 60,
            self::StockKeeper => 40,
            self::Cashier => 30,
            self::Waiter, self::Cook => 20,
            self::Courier => 10,
        };
    }

    /** @return list<P> */
    public function permissions(): array
    {
        $management = [
            P::OrganizationView, P::EstablishmentView, P::EmployeeView, P::RoleView,
        ];

        return match ($this) {
            self::Owner => P::cases(),
            self::OrganizationAdmin => array_values(array_filter(
                P::cases(),
                fn (P $p): bool => $p !== P::OrganizationArchive,
            )),
            self::EstablishmentManager => [
                ...$management,
                P::EstablishmentUpdate, P::EstablishmentArchive,
                P::EmployeeInvite, P::EmployeeUpdate, P::EmployeeDeactivate, P::RoleAssign,
                P::CatalogView, P::CatalogManage, P::OrderCreate, P::OrderCancel, P::PaymentCreate, P::PaymentRefund,
                P::CashOpen, P::CashClose, P::KitchenView, P::InventoryManage, P::ReportView,
            ],
            self::Accountant => [P::OrganizationView, P::EstablishmentView, P::ReportView, P::AccountingExport, P::CatalogView, P::TaxManage],
            self::Cashier => [P::EstablishmentView, P::CatalogView, P::OrderCreate, P::PaymentCreate, P::CashOpen, P::CashClose],
            self::Waiter => [P::EstablishmentView, P::CatalogView, P::OrderCreate],
            self::Cook => [P::EstablishmentView, P::CatalogView, P::KitchenView],
            self::StockKeeper => [P::EstablishmentView, P::InventoryManage, P::CatalogView, P::CatalogManage],
            self::Courier => [P::EstablishmentView, P::DeliveryHandle],
        };
    }
}
