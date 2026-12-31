<?php

namespace App\Support;

final class Money
{
    /** "R 1 250", "USD 175.50". Cents only when there are any. */
    public static function show($value, ?string $code = 'ZAR'): string
    {
        $v = round((float) $value, 2);

        return ($v < 0 ? '-' : '') . (in_array($code, [null, '', 'ZAR'], true) ? 'R' : $code) . "\u{00A0}"
            . number_format(abs($v), fmod($v, 1) ? 2 : 0, '.', "\u{00A0}");
    }

    /** Each currency on its own, never added together: "R 12 000 and USD 400". Empty when there is nothing. */
    public static function mixed($rows, string $field): string
    {
        return $rows->groupBy(fn ($r) => $r->currency ?: 'ZAR')->sortKeysDesc()
            ->map(fn ($r, $code) => self::show(round((float) $r->sum($field)), $code))->implode(' and ');
    }
}
