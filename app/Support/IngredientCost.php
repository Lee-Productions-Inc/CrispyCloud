<?php

namespace App\Support;

/** Estimated reference costing, not FIFO or actual lot valuation. */
class IngredientCost
{
    /** UI display: at least two decimal places, preserving significant sub-cent digits. */
    public static function formatUnitCost(string|float|int|null $unitCost, bool $group = true): string
    {
        if ($unitCost === null) {
            return '';
        }
        return self::formatDecimal($unitCost, 4, $group);
    }

    /** Strip storage padding without silently rounding a genuinely precise legacy quantity. */
    public static function formatQuantityInput(string|float|int $quantity): string
    {
        return self::formatDecimal($quantity, 3, false);
    }

    private static function formatDecimal(string|float|int $value, int $scale, bool $group): string
    {
        [$whole, $fraction] = explode('.', number_format((float) $value, $scale, '.', $group ? ',' : ''));
        return $whole . '.' . str_pad(rtrim($fraction, '0'), 2, '0');
    }

    public static function lineCost(string|float|int $quantity, string|float|int|null $unitCost): ?string
    {
        if ($unitCost === null) {
            return null;
        }

        return number_format(round(abs((float) $quantity) * (float) $unitCost, 2), 2, '.', '');
    }

    public static function purchaseUnitCost(string|float|int $quantity, string|float|int $total): string
    {
        return number_format((float) $total / (float) $quantity, 4, '.', '');
    }
}
