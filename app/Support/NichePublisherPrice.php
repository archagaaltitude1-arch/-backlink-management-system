<?php

namespace App\Support;

class NichePublisherPrice
{
    /**
     * Return a stable catalogue price between $5 and $15 for a publisher domain.
     */
    public static function forDomain(string $domain): float
    {
        $seed = abs(crc32(strtolower(trim($domain))));

        return (float) (5 + ($seed % 11));
    }
}
