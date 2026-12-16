<?php

declare(strict_types=1);

/*
| Catalogue des connecteurs. « available » : activable par organisation (en
| attente d'identifiants, aucune connexion réelle à ce stade) ; « planned » :
| prévu dans la feuille de route. « feature » : fonctionnalité d'offre requise.
| « fields » : paramètres de configuration (les champs « secret » sont chiffrés).
*/
return [
    'connectors' => [
        'kori_caisse' => [
            'name' => 'KORI CAISSE', 'category' => 'ecosystem', 'availability' => 'available', 'feature' => 'integrations_ecosystem',
            'description' => 'Synchronisation des ventes, des tickets et des terminaux de caisse KORI.',
            'fields' => ['account_id' => ['label' => 'Identifiant de compte KORI', 'secret' => false], 'api_key' => ['label' => 'Clé API', 'secret' => true]],
        ],
        'naba_trans' => [
            'name' => 'NABA TRANS', 'category' => 'ecosystem', 'availability' => 'available', 'feature' => 'integrations_ecosystem',
            'description' => 'Livraison des commandes et suivi des coursiers.',
            'fields' => ['merchant_id' => ['label' => 'Identifiant marchand', 'secret' => false], 'api_key' => ['label' => 'Clé API', 'secret' => true]],
        ],
        'wagesse' => [
            'name' => 'WAGESSE', 'category' => 'ecosystem', 'availability' => 'available', 'feature' => 'integrations_ecosystem',
            'description' => 'Approvisionnement et transport de marchandises.',
            'fields' => ['account_id' => ['label' => 'Identifiant de compte', 'secret' => false], 'api_key' => ['label' => 'Clé API', 'secret' => true]],
        ],
        'mailerlite' => [
            'name' => 'MailerLite', 'category' => 'marketing', 'availability' => 'available', 'feature' => null,
            'description' => 'Campagnes marketing. Indépendant des e-mails transactionnels (SMTP).',
            'fields' => ['group_id' => ['label' => 'Groupe d\'abonnés', 'secret' => false], 'api_key' => ['label' => 'Clé API', 'secret' => true]],
        ],
        'stripe' => [
            'name' => 'Stripe', 'category' => 'payments', 'availability' => 'planned', 'feature' => 'integrations_payments',
            'description' => 'Paiement par carte bancaire.', 'fields' => [],
        ],
        'orange_money' => [
            'name' => 'Orange Money', 'category' => 'payments', 'availability' => 'planned', 'feature' => 'integrations_payments',
            'description' => 'Paiement Mobile Money Orange.', 'fields' => [],
        ],
        'wave' => [
            'name' => 'Wave', 'category' => 'payments', 'availability' => 'planned', 'feature' => 'integrations_payments',
            'description' => 'Paiement Mobile Money Wave.', 'fields' => [],
        ],
        'moov_money' => [
            'name' => 'Moov Money', 'category' => 'payments', 'availability' => 'planned', 'feature' => 'integrations_payments',
            'description' => 'Paiement Mobile Money Moov.', 'fields' => [],
        ],
        'stock' => ['name' => 'Logiciel de stocks', 'category' => 'future', 'availability' => 'planned', 'feature' => 'stock', 'description' => 'Futur logiciel de gestion de stocks de l\'écosystème.', 'fields' => []],
        'hr' => ['name' => 'Logiciel RH', 'category' => 'future', 'availability' => 'planned', 'feature' => null, 'description' => 'Plannings, présences et paie.', 'fields' => []],
        'hotel' => ['name' => 'Logiciel hôtelier', 'category' => 'future', 'availability' => 'planned', 'feature' => null, 'description' => 'Chambres, room service et facturation hôtelière.', 'fields' => []],
        'accounting' => ['name' => 'Logiciel comptable', 'category' => 'future', 'availability' => 'planned', 'feature' => 'accounting_export', 'description' => 'Écritures et exports comptables.', 'fields' => []],
        'crm' => ['name' => 'CRM', 'category' => 'future', 'availability' => 'planned', 'feature' => null, 'description' => 'Fidélité et relation client.', 'fields' => []],
    ],
    'categories' => [
        'ecosystem' => 'Écosystème ECOM TOUCH',
        'payments' => 'Paiements',
        'marketing' => 'Marketing',
        'future' => 'Logiciels prévus',
    ],
];
