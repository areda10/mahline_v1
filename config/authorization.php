<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | MAHLINE Role Permission Matrix
    |--------------------------------------------------------------------------
    |
    | Each role receives only the permissions explicitly declared here.
    | Cooperative scope and status-transition rules remain enforced by policies
    | and the UserManagement domain service; permissions alone are not enough.
    |
    */

    'role_permissions' => [

        /*
         * Global MAHLINE platform administration.
         */
        'super_admin_root' => [
            'accounting.documents.view',
            'accounting.documents.manage',
            'accounting.fixed_assets.view',
            'accounting.fixed_assets.create',
            'accounting.fixed_assets.approve',
            'accounting.fixed_assets.depreciation.create',
            'accounting.fixed_assets.depreciation.approve',
            'accounting.fixed_assets.impairment.create',
            'accounting.fixed_assets.impairment.approve',
            'accounting.fixed_assets.disposal.create',
            'accounting.fixed_assets.disposal.approve',
            'accounting.configuration.view',
            'accounting.reports.view',

            'accounting.entries.create',
            'accounting.journals.manage',
            'accounting.periods.manage',
            'accounting.periods.close',

            'audit.view',
            'membership.view',

            'cooperatives.view',
            'cooperatives.create',
            'cooperatives.update',
            'cooperatives.delete',

            'users.view',
            'users.update',
            'users.create',
            'users.invite',
            'users.password_reset',
            'users.activate',
            'users.deactivate',
            'users.suspend',
            'users.archive',
            'users.restore',
            'users.delete',
            'users.restore_deleted',
            'users.assign_super_admin',
            'users.unassign_super_admin',

            'catalogs.view',
            'catalogs.create',
            'catalogs.update',
            'catalogs.delete',
            'catalogs.restore',
            'catalogs.force_delete',

            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',
            'categories.restore',
            'categories.force_delete',

            'products.view',
            'products.create',
            'products.update',
            'products.delete',
            'products.restore',
            'products.force_delete',

            'inventory.stock.view',
            'inventory.stock.initialize',
            'inventory.stock.adjust',
            'inventory.stock.receive',
            'inventory.movements.view',
            'inventory.reservations.create',
            'inventory.reservations.consume',
            'inventory.reservations.release',
            'inventory.quarantine.manage',
            'inventory.quarantine.authorize_sale',
            'inventory.quarantine.revoke_sale',
            'inventory.count.create',
            'inventory.count.perform',
            'inventory.count.validate',
            'inventory.count.cancel',
            'inventory.threshold.manage',
            'inventory.reports.view',
            'inventory.reports.export',
            'inventory.security_reports.create',
            'inventory.security_reports.view',
            'inventory.security_reports.manage',
            'inventory.security_reports.close',
            'inventory.security_reports.reopen',
            'orders.safety_holds.resolve',
            'delivery.missions.view',
            'finance.invoices.view',
            'finance.receipts.view',
            'finance.carrier_cod_remittances.confirm',
            'delivery.missions.update',
        ],

        /*
         * Administration of assigned cooperatives.
         */
        'super_admin' => [
            'accounting.documents.view',
            'accounting.documents.manage',
            'accounting.fixed_assets.view',
            'accounting.configuration.view',
            'accounting.reports.view',
            'accounting.entries.create',
            'accounting.journals.manage',
            'accounting.periods.manage',
            'accounting.periods.close',
            'accounting.fixed_assets.create',
            'accounting.fixed_assets.approve',
            'accounting.fixed_assets.depreciation.create',
            'accounting.fixed_assets.depreciation.approve',
            'accounting.fixed_assets.impairment.create',
            'accounting.fixed_assets.impairment.approve',
            'accounting.fixed_assets.disposal.create',
            'accounting.fixed_assets.disposal.approve',
            'finance.invoices.view',
            'finance.receipts.view',
            'membership.view',
            'cooperatives.view',
            'cooperatives.create',
            'cooperatives.update',

            'users.view',
            'users.update',
            'users.create',
            'users.invite',
            'users.password_reset',
            'users.deactivate',
            'users.suspend',

            'catalogs.view',
            'catalogs.create',
            'catalogs.update',
            'catalogs.delete',
            'catalogs.restore',

            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',
            'categories.restore',

            'products.view',
            'products.create',
            'products.update',
            'products.delete',
            'products.restore',

            'inventory.stock.view',
            'inventory.stock.initialize',
            'inventory.stock.adjust',
            'inventory.stock.receive',
            'inventory.movements.view',
            'inventory.reservations.create',
            'inventory.reservations.consume',
            'inventory.reservations.release',
            'inventory.quarantine.manage',
            'inventory.quarantine.authorize_sale',
            'inventory.quarantine.revoke_sale',
            'inventory.count.create',
            'inventory.count.perform',
            'inventory.count.validate',
            'inventory.count.cancel',
            'inventory.threshold.manage',
            'inventory.reports.view',
            'inventory.reports.export',
            'inventory.security_reports.view',
            'inventory.security_reports.manage',
            'inventory.security_reports.close',
            'inventory.security_reports.reopen',
            'orders.safety_holds.resolve',
        ],

        /*
         * Administration of the user's own cooperative.
         * Cooperative administrators may consult users and update the
         * profile fields permitted in their own cooperative. They cannot
         * create, delete, reassign, or change account roles/statuses.
         */
        'cooperative_admin' => [
            'accounting.documents.view',
            'accounting.documents.manage',
            'accounting.fixed_assets.view',
            'accounting.configuration.view',
            'accounting.reports.view',
            'accounting.entries.create',
            'accounting.journals.manage',
            'accounting.periods.manage',
            'accounting.fixed_assets.create',
            'accounting.fixed_assets.depreciation.create',
            'accounting.fixed_assets.impairment.create',
            'accounting.fixed_assets.disposal.create',
            'finance.invoices.view',
            'finance.receipts.view',
            'membership.view',
            'membership.manage',
            'membership.decide',
            'cooperatives.view',
            'cooperatives.update',

            'users.view',
            'users.update',
            'users.password_reset',
            // Invitations are reserved to root and super administrators.

            'catalogs.view',
            'catalogs.create',
            'catalogs.update',
            'catalogs.delete',
            'catalogs.restore',

            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',
            'categories.restore',

            'products.view',
            'products.create',
            'products.update',
            'products.delete',
            'products.restore',

            'inventory.stock.view',
            'inventory.stock.initialize',
            'inventory.stock.adjust',
            'inventory.stock.receive',
            'inventory.movements.view',
            'inventory.reservations.create',
            'inventory.reservations.consume',
            'inventory.reservations.release',
            'inventory.quarantine.manage',
            'inventory.quarantine.authorize_sale',
            'inventory.quarantine.revoke_sale',
            'inventory.count.create',
            'inventory.count.perform',
            'inventory.count.validate',
            'inventory.count.cancel',
            'inventory.threshold.manage',
            'inventory.reports.view',
            'inventory.reports.export',
            'inventory.security_reports.view',
            'inventory.security_reports.manage',
            'inventory.security_reports.close',
            'inventory.security_reports.reopen',
            'orders.safety_holds.resolve',
        ],

        /*
         * Standard cooperative user.
         */
        'user' => [
            'cooperatives.view',
            'catalogs.view',
            'categories.view',
            'products.view',

            'inventory.stock.view',
            'inventory.count.perform',
            'inventory.reservations.consume',
            'inventory.reports.view',
            'inventory.security_reports.create',
            'inventory.security_reports.view_own',
        ],

        /*
         * Public marketplace customer. Customer access is controlled by
         * dedicated customer routes and ownership policies, not back-office
         * cooperative permissions.
         */
        'customer' => [],

        'delivery_carrier' => [
            'delivery.missions.view',
            'delivery.missions.update',
        ],

    ],

];
