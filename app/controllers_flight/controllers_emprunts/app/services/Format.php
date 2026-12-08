<?php

namespace app\services;

class Format
{
    public static function date(?string $value, bool $withTime = false): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return $value;
        }
        return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $ts);
    }

    /** Code d'affichage d'une unité (la base n'a pas de code d'inventaire). */
    public static function unitCode(int $unitId): string
    {
        return 'U-' . str_pad((string) $unitId, 3, '0', STR_PAD_LEFT);
    }
}
