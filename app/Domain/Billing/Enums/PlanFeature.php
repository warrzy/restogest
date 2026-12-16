<?php

declare(strict_types=1);

namespace App\Domain\Billing\Enums;

/** Fonctionnalités activables par offre (catalogue stable, codes en anglais). */
enum PlanFeature: string
{
    case Pos = 'pos';
    case Tables = 'tables';
    case KitchenDisplay = 'kitchen_display';
    case QrMenu = 'qr_menu';
    case MultiEstablishment = 'multi_establishment';
    case Stock = 'stock';
    case Purchasing = 'purchasing';
    case Reservations = 'reservations';
    case Reports = 'reports';
    case AccountingExport = 'accounting_export';
    case OfflineMode = 'offline_mode';
    case EcosystemIntegrations = 'integrations_ecosystem';
    case PaymentIntegrations = 'integrations_payments';
    case ApiAccess = 'api_access';
    case PrioritySupport = 'priority_support';

    public function label(): string
    {
        return match ($this) {
            self::Pos => 'Caisse tactile',
            self::Tables => 'Salles et tables',
            self::KitchenDisplay => 'Écran cuisine',
            self::QrMenu => 'Menu QR code',
            self::MultiEstablishment => 'Plusieurs établissements',
            self::Stock => 'Stocks',
            self::Purchasing => 'Achats et fournisseurs',
            self::Reservations => 'Réservations',
            self::Reports => 'Rapports',
            self::AccountingExport => 'Exports comptables',
            self::OfflineMode => 'Mode hors connexion',
            self::EcosystemIntegrations => 'Intégrations KORI CAISSE, NABA TRANS, WAGESSE',
            self::PaymentIntegrations => 'Paiements en ligne et Mobile Money',
            self::ApiAccess => 'Accès API',
            self::PrioritySupport => 'Support prioritaire',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $f): array => ['value' => $f->value, 'label' => $f->label()], self::cases());
    }
}
