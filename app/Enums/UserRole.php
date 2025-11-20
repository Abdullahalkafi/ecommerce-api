<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case VENDOR = 'vendor';
    case CUSTOMER = 'customer';

    /**
     * Get all available roles
     * 
     * @return array
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get human readable label
     * 
     * @return string
     */
    public function label(): string
    {
        return match($this) {
            self::ADMIN => 'Administrator',
            self::VENDOR => 'Vendor',
            self::CUSTOMER => 'Customer',
        };
    }

    /**
     * Get role permissions
     * 
     * @return array
     */
    public function permissions(): array
    {
        return match($this) {
            self::ADMIN => [
                'manage_users',
                'manage_all_products',
                'manage_all_orders',
                'view_all_orders',
                'manage_inventory',
                'view_reports',
                'manage_settings',
            ],
            self::VENDOR => [
                'manage_own_products',
                'view_own_orders',
                'manage_own_inventory',
                'update_order_status',
            ],
            self::CUSTOMER => [
                'create_orders',
                'view_own_orders',
                'cancel_own_orders',
                'view_products',
            ],
        };
    }

    /**
     * Check if role has specific permission
     * 
     * @param string $permission
     * @return bool
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions());
    }

    /**
     * Check if role is admin
     * 
     * @return bool
     */
    public function isAdmin(): bool
    {
        return $this === self::ADMIN;
    }

    /**
     * Check if role is vendor
     * 
     * @return bool
     */
    public function isVendor(): bool
    {
        return $this === self::VENDOR;
    }

    /**
     * Check if role is customer
     * 
     * @return bool
     */
    public function isCustomer(): bool
    {
        return $this === self::CUSTOMER;
    }

    /**
     * Get dashboard route based on role
     * 
     * @return string
     */
    public function dashboardRoute(): string
    {
        return match($this) {
            self::ADMIN => '/admin/dashboard',
            self::VENDOR => '/vendor/dashboard',
            self::CUSTOMER => '/customer/dashboard',
        };
    }
}