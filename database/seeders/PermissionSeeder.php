<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Identity\Authorization\Models\Permission;
use Illuminate\Database\Seeder;

final class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Audit
            'audit.view' => 'Consulter le journal d’audit',

            // Accounting
            'accounting.documents.view' => 'Consulter les pièces justificatives comptables dans le périmètre autorisé',
            'accounting.documents.manage' => 'Enregistrer les pièces justificatives comptables dans le périmètre autorisé',
            'accounting.fixed_assets.view' => 'Consulter le registre et les rapprochements des immobilisations dans le périmètre autorisé',
            'accounting.fixed_assets.create' => 'Créer des brouillons d’acquisition d’immobilisations dans le périmètre autorisé',
            'accounting.fixed_assets.approve' => 'Approuver les acquisitions d’immobilisations dans le périmètre autorisé',
            'accounting.fixed_assets.depreciation.create' => 'Créer des brouillons d’amortissement des immobilisations dans le périmètre autorisé',
            'accounting.fixed_assets.depreciation.approve' => 'Approuver les amortissements des immobilisations dans le périmètre autorisé',
            'accounting.fixed_assets.impairment.create' => 'Créer des brouillons de dépréciation des immobilisations dans le périmètre autorisé',
            'accounting.fixed_assets.impairment.approve' => 'Approuver les dépréciations des immobilisations dans le périmètre autorisé',
            'accounting.fixed_assets.disposal.create' => 'Créer des brouillons de sortie d’immobilisations dans le périmètre autorisé',
            'accounting.fixed_assets.disposal.approve' => 'Approuver les sorties d’immobilisations dans le périmètre autorisé',
            'accounting.configuration.view' => 'Consulter la configuration comptable de la coopérative',
            'accounting.reports.view' => 'Consulter le grand livre et la balance générale dans le périmètre autorisé',
            'accounting.entries.create' => 'Créer et comptabiliser les écritures manuelles dans le périmètre autorisé',
            'accounting.journals.manage' => 'Créer et configurer les journaux comptables de la coopérative',
            'accounting.periods.manage' => 'Ouvrir les périodes comptables de la coopérative',
            'accounting.periods.close' => 'Clôturer les périodes comptables de la coopérative',

            // Finance
            'finance.invoices.view' => 'Consulter les factures dans le périmètre autorisé',
            'finance.receipts.view' => 'Consulter les reçus COD dans le périmètre autorisé',
            'finance.carrier_cod_remittances.confirm' => 'Vérifier et confirmer les remises COD des transporteurs',

            // Delivery
            'delivery.missions.view' => 'Consulter les missions de livraison attribuées',
            'delivery.missions.update' => 'Valider la prise en charge et la livraison',

            // Cooperatives
            'cooperatives.view' => 'Consulter les coopératives',
            'cooperatives.create' => 'Créer une coopérative',
            'cooperatives.update' => 'Modifier les coopératives',
            'cooperatives.delete' => 'Supprimer les coopératives',

            // Membership
            'membership.view' => 'Consulter le registre des adhérents dans le périmètre autorisé',
            'membership.manage' => 'Gérer les adhérents de sa coopérative',
            'membership.decide' => 'Décider des demandes et changements de statut des adhérents',

            // User management
            'users.view' => 'Consulter les utilisateurs',
            'users.update' => 'Modifier les fiches et adresses des utilisateurs dans le périmètre autorisé',
            'users.create' => 'Créer les comptes internes dans le périmètre autorisé (Root et Super Admin)',
            'users.invite' => 'Envoyer et renvoyer les invitations de compte',
            'users.password_reset' => 'Envoyer un lien sécurisé de réinitialisation du mot de passe',
            'users.activate' => 'Activer les utilisateurs',
            'users.deactivate' => 'Désactiver les utilisateurs',
            'users.suspend' => 'Suspendre les utilisateurs',
            'users.archive' => 'Archiver les utilisateurs',
            'users.restore' => 'Restaurer les utilisateurs archivés',
            'users.delete' => 'Supprimer logiquement les utilisateurs',
            'users.restore_deleted' => 'Restaurer les utilisateurs supprimés logiquement',
            'users.assign_super_admin' => 'Affecter un super administrateur à une coopérative',
            'users.unassign_super_admin' => 'Retirer l’affectation d’un super administrateur',

            // Catalogs
            'catalogs.view' => 'Consulter les catalogues',
            'catalogs.create' => 'Créer un catalogue',
            'catalogs.update' => 'Modifier un catalogue',
            'catalogs.delete' => 'Supprimer un catalogue',
            'catalogs.restore' => 'Restaurer un catalogue',
            'catalogs.force_delete' => 'Supprimer définitivement un catalogue',

            // Categories
            'categories.view' => 'Consulter les catégories',
            'categories.create' => 'Créer une catégorie',
            'categories.update' => 'Modifier une catégorie',
            'categories.delete' => 'Supprimer une catégorie',
            'categories.restore' => 'Restaurer une catégorie',
            'categories.force_delete' => 'Supprimer définitivement une catégorie',

            // Products
            'products.view' => 'Consulter les produits',
            'products.create' => 'Créer un produit',
            'products.update' => 'Modifier un produit',
            'products.delete' => 'Supprimer un produit',
            'products.restore' => 'Restaurer un produit',
            'products.force_delete' => 'Supprimer définitivement un produit',

            // Inventory
            'inventory.stock.view' => 'Consulter l’état du stock dans le périmètre autorisé',
            'inventory.stock.initialize' => 'Initialiser le stock',
            'inventory.stock.adjust' => 'Effectuer des ajustements de stock',
            'inventory.stock.receive' => 'Enregistrer des entrées de stock',
            'inventory.movements.view' => 'Consulter les mouvements de stock',
            'inventory.reservations.create' => 'Créer les réservations de stock à la confirmation coopérative',
            'inventory.reservations.consume' => 'Consommer les réservations au retrait effectif par la livraison',
            'inventory.reservations.release' => 'Libérer les réservations selon le workflow commercial ou de sécurité autorisé',
            'inventory.quarantine.manage' => 'Gérer les quarantaines et inspections',
            'inventory.quarantine.authorize_sale' => 'Autoriser la vente de quantités en quarantaine',
            'inventory.quarantine.revoke_sale' => 'Révoquer une autorisation de vente en quarantaine',
            'inventory.count.create' => 'Créer une session d’inventaire physique',
            'inventory.count.perform' => 'Effectuer les comptages physiques',
            'inventory.count.validate' => 'Valider les comptages physiques',
            'inventory.count.cancel' => 'Annuler logiquement une session d’inventaire',
            'inventory.threshold.manage' => 'Configurer les seuils de stock',
            'inventory.reports.view' => 'Consulter les rapports Inventory',
            'inventory.reports.export' => 'Exporter les rapports Inventory en PDF',
            'inventory.security_reports.create' => 'Signaler un risque de sécurité Inventory',
            'inventory.security_reports.view' => 'Consulter les signalements de sécurité dans le périmètre autorisé',
            'inventory.security_reports.view_own' => 'Consulter le suivi de ses propres signalements',
            'inventory.security_reports.manage' => 'Traiter les signalements de sécurité',
            'inventory.security_reports.close' => 'Clôturer les signalements de sécurité',
            'inventory.security_reports.reopen' => 'Réouvrir les signalements de sécurité',
            'orders.safety_holds.resolve' => 'Décider de la reprise ou de l’annulation après un blocage de sécurité',
        ];

        foreach ($permissions as $slug => $name) {
            Permission::query()
                ->withTrashed()
                ->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'description' => $name,
                        'is_active' => true,
                        'deleted_at' => null,
                    ],
                );
        }
    }
}
