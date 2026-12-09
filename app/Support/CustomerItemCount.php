<?php

namespace App\Support;

final class CustomerItemCount
{
    /** Group only explicitly linked lines; never guess from product names or quantities. */
    public static function groupLines(array $cart): array
    {
        $groups = [];
        foreach ($cart as $lineId => $item) {
            $parent = $item['meal_line_id'] ?? null;
            $root = is_string($parent) && $parent !== $lineId && isset($cart[$parent])
                && empty($cart[$parent]['meal_line_id']) ? $parent : $lineId;
            $groups[$root][] = $lineId;
        }

        return $groups;
    }

    /** Count servings on visible cards, including drinks purchased on their own. */
    public static function cart(array $lines): int
    {
        $quantity = 0;
        foreach (self::groupLines($lines) as $root => $ids) {
            $quantity += (int) ($lines[$root]['quantity'] ?? 0);
        }

        return $quantity;
    }

    /** Checkout gives a meal and its drink the same UUID and serving quantity. */
    public static function orderLabel(iterable $items): string
    {
        $quantity = 0;
        $groups = [];
        foreach ($items as $item) {
            $units = (int) $item->quantity;
            $quantity += $units;
            $key = $item->meal_group_key ?? null;
            if (is_string($key) && $key !== '') {
                $groups[$key][] = $units;
            }
        }

        // Keep unlinked legacy items and incomplete groups individually counted.
        foreach ($groups as $pair) {
            if (count($pair) === 2 && $pair[0] === $pair[1]) {
                $quantity -= $pair[0];
            }
        }

        return $quantity . ($quantity === 1 ? ' item' : ' items');
    }
}
