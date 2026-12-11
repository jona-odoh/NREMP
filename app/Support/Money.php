<?php

namespace App\Support;

final class Money
{
    public static function formatNaira(float|int|string|null $amount): string
    {
        $numeric = $amount !== null ? (float) $amount : 0.0;

        return '₦'.number_format(round($numeric), 0, '.', ',');
    }
}
