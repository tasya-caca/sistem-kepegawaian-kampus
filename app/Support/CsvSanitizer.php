<?php

namespace App\Support;

class CsvSanitizer
{
    /**
     * Cegah CSV/Formula Injection di Excel dengan menambahkan apostrof pada sel yang diawali =, +, -, @, tab, atau CR.
     */
    public static function escapeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        $firstChar = $str[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Sanitasi satu baris array sel CSV.
     *
     * @param  array<int, mixed>  $row
     * @return array<int, mixed>
     */
    public static function escapeRow(array $row): array
    {
        return array_map(
            fn ($cell) => is_int($cell) || is_float($cell) ? $cell : self::escapeCell($cell),
            $row
        );
    }
}
