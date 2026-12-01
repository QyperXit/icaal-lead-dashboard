<?php

namespace App\Support;

class Postcode
{
    /**
     * "so14  3jx" becomes "SO14 3JX": upper case, one space before the last three characters.
     * Consistent storage makes postcodes comparable later, for example when matching areas.
     */
    public static function normalise(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $compact = strtoupper((string) preg_replace('/\s+/', '', $value));

        return strlen($compact) > 3
            ? substr($compact, 0, -3).' '.substr($compact, -3)
            : $compact;
    }
}
