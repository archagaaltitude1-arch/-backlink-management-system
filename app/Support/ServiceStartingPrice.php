<?php

namespace App\Support;

class ServiceStartingPrice
{
    public static function label(string $slug): ?string
    {
        $lowest = self::amount($slug);

        if ($lowest === null) {
            return null;
        }

        $formatted = floor($lowest) == $lowest
            ? number_format($lowest, 0)
            : number_format($lowest, 2);

        return 'From $'.$formatted;
    }

    public static function amount(string $slug): ?float
    {
        $tiers = config('backlink_services.'.$slug.'.tiers', []);
        $lowest = null;

        foreach (is_array($tiers) ? $tiers : [] as $tier) {
            $price = (string) ($tier['price'] ?? '');

            if (! preg_match('/\$([0-9,]+(?:\.[0-9]+)?)/', $price, $match)) {
                continue;
            }

            $value = (float) str_replace(',', '', $match[1]);

            if ($lowest === null || $value < $lowest) {
                $lowest = $value;
            }
        }

        return $lowest;
    }
}
