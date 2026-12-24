<?php

namespace App\Support;

/**
 * What managers and sellers may do. The main admin turns each one on or off per role.
 * Settings and staff accounts are not in the list: they always stay with the main admin.
 */
class Permissions
{
    public const ROLES = ['manager' => 'Manager', 'seller' => 'Seller'];

    /** Never given to a manager or seller. */
    public const OWNER_ONLY = ['settings', 'staff'];

    /** group => [key => [label, on for managers at first, on for sellers at first]] */
    private const LIST = [
        'Orders' => [
            'orders.view' => ['See orders, invoices and tracking', true, true],
            'orders.manage' => ['Confirm orders, change status, add tracking updates', true, true],
            'orders.edit' => ['Change the customer name, phone, address and courier', true, true],
            'orders.payments' => ['Add, accept and reject payments', true, false],
            'orders.export' => ['Download the order list', true, false],
            'fraud' => ['Check fake orders, block phones and IPs', true, false],
        ],
        'Products' => [
            'products.manage' => ['Add and change products, prices, stock and pictures', true, true],
            'products.delete' => ['Delete products', true, false],
            'catalog' => ['Categories and brands', true, true],
            'reviews' => ['Approve and delete reviews', true, true],
            'coupons' => ['Coupons', true, false],
        ],
        'Customers and support' => [
            'support' => ['Read and answer support tickets and messages', true, true],
            'customers.view' => ['See customer accounts', true, true],
            'customers.message' => ['Send messages to customers', true, true],
            'customers.block' => ['Block customers', true, false],
            'customers.delete' => ['Delete customer accounts', false, false],
        ],
        'Shop' => [
            'reports' => ['Sales totals on the dashboard', true, false],
            'visitors' => ['Visitors', true, false],
            'seo' => ['SEO and Google ranking', true, false],
            'website' => ['Banners, home page, menus, pages and comments', true, false],
        ],
    ];

    public static function groups(): array
    {
        return self::LIST;
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(array_merge(...array_values(self::LIST)));
    }

    /** @return list<string> what this role may do now */
    public static function of(string $role): array
    {
        if (! isset(self::ROLES[$role])) {
            return [];
        }
        $saved = json_decode((string) setting("permissions_{$role}"), true);
        if (is_array($saved)) {
            return array_values(array_intersect(self::keys(), $saved));
        }
        $column = $role === 'manager' ? 1 : 2;

        return array_keys(array_filter(array_merge(...array_values(self::LIST)), fn ($row) => $row[$column]));
    }
}
