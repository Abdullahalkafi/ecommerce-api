<?php

namespace App\Enums;

enum ProductStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case OUT_OF_STOCK = 'out_of_stock';

    /**
     * Get all available statuses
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
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::OUT_OF_STOCK => 'Out of Stock',
        };
    }

    /**
     * Get status color for UI
     * 
     * @return string
     */
    public function color(): string
    {
        return match($this) {
            self::ACTIVE => 'green',
            self::INACTIVE => 'gray',
            self::OUT_OF_STOCK => 'red',
        };
    }

    /**
     * Check if product is purchasable
     * 
     * @return bool
     */
    public function isPurchasable(): bool
    {
        return $this === self::ACTIVE;
    }

    /**
     * Check if product is visible to customers
     * 
     * @return bool
     */
    public function isVisible(): bool
    {
        return in_array($this, [self::ACTIVE, self::OUT_OF_STOCK]);
    }

    /**
     * Check if product can be edited
     * 
     * @return bool
     */
    public function canBeEdited(): bool
    {
        return true; // All statuses allow editing
    }

    /**
     * Get icon for status
     * 
     * @return string
     */
    public function icon(): string
    {
        return match($this) {
            self::ACTIVE => 'check-circle',
            self::INACTIVE => 'x-circle',
            self::OUT_OF_STOCK => 'alert-circle',
        };
    }

    /**
     * Get badge HTML class
     * 
     * @return string
     */
    public function badgeClass(): string
    {
        return match($this) {
            self::ACTIVE => 'badge-success',
            self::INACTIVE => 'badge-secondary',
            self::OUT_OF_STOCK => 'badge-danger',
        };
    }
}