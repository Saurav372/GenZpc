<?php

namespace App;

final class StaffMatrix
{
    public const Roles = ['SA' => 'super_admin', 'A' => 'admin', 'PM' => 'product_manager', 'OM' => 'order_manager', 'IM' => 'inventory_manager', 'WH' => 'warehouse_staff', 'AC' => 'accountant', 'CS' => 'customer_support', 'SE' => 'sales_executive'];

    /** Empty lists reserve the action to Super Admin. A suffix denotes a required server-side projection or assignment. */
    public const Matrix = [
        'settings.edit roles.manage permissions.manage templates.edit storage.manage shipping.global stock.display stock.global promotions.policy providers.manage specifications.override rules.override cancellation.override export.complete audit.security' => '',
        'staff.create staff.assign rules.create rules.edit rules.test rules.publish rules.enable rules.disable stock.change stock.override stock.import stock.threshold promotions.create promotions.edit bundles.edit shipping.confirm refund.confirm recovery.approve recovery.reject support.close support.reopen' => 'A',
        'catalogue.view' => 'A PM OM IM WH AC CS SE',
        'templates.view' => 'A PM',
        'specifications.view' => 'A PM OM IM WH AC CS SE',
        'catalogue.create catalogue.edit media.edit' => 'A PM',
        'specifications.verify specifications.flag' => 'PM',
        'stock.view' => 'A PM OM IM WH AC CS SE',
        'orders.view customers.view' => 'A PM:product OM:managed WH:packing AC:billing CS:support SE:sales',
        'orders.create orders.revise' => 'A OM:managed',
        'sales.view sales.assign sales.status' => 'A SE',
        'quotes.create quotes.edit quotes.share' => 'A SE:sales',
        'quotes.verify' => 'A SE',
        'builds.verify assembly.approve' => 'A PM',
        'orders.pack orders.print orders.dispatch' => 'A OM:managed WH:packing',
        'pickup.payment pickup.handover waiting.manage' => 'A OM:managed',
        'cancellation.view' => 'OM WH:hold CS:readonly',
        'cancellation.approve cancellation.reject' => 'OM',
        'support.view support.investigate support.resolve' => 'A PM:product OM:managed CS',
        'support.assign support.priority support.evidence recovery.open recovery.view' => 'A CS',
        'export.workbook' => 'A OM:managed AC',
        'accounting.references' => 'A AC',
        'messages.resend' => 'A OM:managed CS:support',
        'export.business export.audit' => 'A:business',
        'pricing.edit import.prices import.catalogue import.rollback shipping.rates shipping.zones shipping.classes content.edit reviews.moderate seo.edit builds.override' => 'grant',
    ];

    public static function scope(string $role, string $permission): ?string
    {
        $matrix = self::Matrix;
        $alias = array_search($role, self::Roles, true);
        $scope = null;
        foreach ($matrix as $actions => $defaults) {
            if (in_array($permission, explode(' ', $actions), true)) {
                foreach (explode(' ', $defaults) as $grant) {
                    [$key,$limit] = array_pad(explode(':', $grant), 2, 'all');
                    if ($alias === $key) {
                        $scope = $limit;
                    }
                }
            }
        }
        $optional = ['pricing.edit' => ['A', 'PM'], 'import.prices' => ['A', 'PM'], 'import.catalogue' => ['A', 'PM'], 'import.rollback' => ['A', 'PM'], 'shipping.rates' => ['A'], 'shipping.zones' => ['A'], 'shipping.classes' => ['A'], 'content.edit' => ['A', 'PM'], 'reviews.moderate' => ['A', 'PM'], 'seo.edit' => ['A', 'PM'], 'builds.override' => ['A', 'PM'], 'cancellation.view' => ['A', 'PM', 'IM', 'AC'], 'promotions.create' => ['PM'], 'cancellation.approve' => ['A', 'PM', 'IM', 'AC', 'CS'], 'cancellation.reject' => ['A', 'PM', 'IM', 'AC', 'CS'], 'shipping.confirm' => ['OM'], 'promotions.edit' => ['PM'], 'bundles.edit' => ['PM']];
        if (in_array($alias, $optional[$permission] ?? [], true)) {
            $scope = 'all';
        }

        return $scope;
    }
}
