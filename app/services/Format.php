<?php

namespace app\services;

/** Aides de présentation utilisées par les vues et les contrôleurs. */
class Format
{
    /* ------------------------------ Dates / montants ------------------------------ */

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

    /** Montant en Ariary : 2 500 000 Ar */
    public static function money($value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        return number_format((float) $value, 0, ',', ' ') . ' Ar';
    }

    /** Jours entiers entre aujourd'hui et la date (négatif si passée). */
    public static function daysUntil(?string $date): ?int
    {
        if ($date === null || $date === '') {
            return null;
        }
        $ts = strtotime($date);
        if ($ts === false) {
            return null;
        }
        $today = strtotime(date('Y-m-d'));
        return (int) floor(($ts - $today) / 86400);
    }

    /** Code d'affichage d'une unité (la base n'a pas de code d'inventaire). */
    public static function unitCode(int $unitId): string
    {
        return 'U-' . str_pad((string) $unitId, 3, '0', STR_PAD_LEFT);
    }

    /* ------------------------------ Libellés ------------------------------ */

    private const ROLE_NAMES = [
        'ETUDIANT'             => 'Étudiant',
        'ENSEIGNANT'           => 'Enseignant',
        'RESPONSABLE_MATERIEL' => 'Responsable matériel',
        'ADMINISTRATEUR'       => 'Administrateur',
    ];

    public static function roleName(?string $label): string
    {
        $key = strtoupper((string) $label);
        if (isset(self::ROLE_NAMES[$key])) {
            return self::ROLE_NAMES[$key];
        }
        return $label ? ucfirst(strtolower(str_replace('_', ' ', $label))) : '—';
    }

    private const STATUS_LABELS = [
        'EN_ATTENTE'   => 'En attente',
        'ACCEPTEE'     => 'Acceptée',
        'REFUSEE'      => 'Refusée',
        'EN_COURS'     => 'En cours',
        'TERMINE'      => 'Terminé',
        'EN_RETARD'    => 'En retard',
        'DISPONIBLE'   => 'Disponible',
        'EMPRUNTE'     => 'Emprunté',
        'MAINTENANCE'  => 'Maintenance',
        'RETIRE'       => 'Retiré',
        'NEUF'         => 'Neuf',
        'BON'          => 'Bon état',
        'ENDOMMAGE'    => 'Endommagé',
        'HORS_SERVICE' => 'Hors service',
    ];

    private const STATUS_TONES = [
        'ACCEPTEE' => 'success', 'TERMINE' => 'success', 'DISPONIBLE' => 'success', 'NEUF' => 'success', 'BON' => 'success',
        'EN_ATTENTE' => 'warning', 'MAINTENANCE' => 'warning', 'ENDOMMAGE' => 'warning',
        'REFUSEE' => 'danger', 'HORS_SERVICE' => 'danger', 'EN_RETARD' => 'danger',
        'EN_COURS' => 'info', 'EMPRUNTE' => 'info',
        'RETIRE' => 'neutral',
    ];

    public static function statusLabel(?string $status): string
    {
        $key = strtoupper((string) $status);
        return self::STATUS_LABELS[$key] ?? ($status ?: '—');
    }

    /** Pastille de statut colorée. */
    public static function badge(?string $status, ?string $label = null, ?string $tone = null): string
    {
        $key = strtoupper((string) $status);
        $tone = $tone ?? (self::STATUS_TONES[$key] ?? 'neutral');
        $text = $label ?? self::statusLabel($status);
        return '<span class="badge badge-' . $tone . '">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</span>';
    }

    public static function categoryIcon(?string $name): string
    {
        $n = mb_strtolower((string) $name);
        return match (true) {
            str_contains($n, 'inform')                                     => '💻',
            str_contains($n, 'audiovis') || str_contains($n, 'vidéo')      => '📽️',
            str_contains($n, 'son')                                        => '🎙️',
            str_contains($n, 'labo') || str_contains($n, 'scien')          => '🔬',
            str_contains($n, 'sport')                                      => '⚽',
            str_contains($n, 'mobilier')                                   => '🪑',
            default                                                        => '📦',
        };
    }

    public static function initials(?array $user): string
    {
        $f = (string) ($user['first_name'] ?? '');
        $l = (string) ($user['last_name'] ?? '');
        $i = mb_strtoupper(mb_substr($f, 0, 1) . mb_substr($l, 0, 1));
        return $i !== '' ? $i : 'U';
    }

    public static function fullName(?array $user): string
    {
        return trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
    }

    /* ------------------------------ Icônes ------------------------------ */

    public static function icon(string $name, string $class = ''): string
    {
        $cls = trim('icon ' . $class);
        return '<svg class="' . $cls . '" aria-hidden="true"><use href="#i-' . $name . '"/></svg>';
    }

    /* ------------------------------ Formulaires ------------------------------ */

    /** Mémorise la saisie et les erreurs pour le prochain affichage (jamais les mots de passe). */
    public static function withForm(array $input, array $errors = []): void
    {
        foreach (array_keys($input) as $key) {
            if (stripos((string) $key, 'password') !== false) {
                unset($input[$key]);
            }
        }
        $_SESSION['_old'] = $input;
        $_SESSION['_errors'] = $errors;
    }

    public static function old(string $key, $default = '')
    {
        return $_SESSION['_old'][$key] ?? $default;
    }

    public static function error(string $key): ?string
    {
        return $_SESSION['_errors'][$key] ?? null;
    }

    public static function clearForm(): void
    {
        unset($_SESSION['_old'], $_SESSION['_errors']);
    }

    /** Message d'erreur sous un champ. */
    public static function fieldError(string $key): string
    {
        $msg = self::error($key);
        if ($msg === null) {
            return '';
        }
        return '<span class="field-error">' . self::icon('alert', 'icon-sm') . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</span>';
    }

    /** Classe « has-error » si le champ est en erreur. */
    public static function errClass(string $key): string
    {
        return self::error($key) !== null ? ' has-error' : '';
    }

    /* ------------------------------ Pagination ------------------------------ */

    public static function pageUrl(string $base, array $query, int $page): string
    {
        unset($query['page']);
        $query = array_filter($query, fn($v) => $v !== '' && $v !== null);
        if ($page > 1) {
            $query['page'] = $page;
        }
        return $base . ($query ? '?' . http_build_query($query) : '');
    }

    public static function pagination(int $page, int $totalPages, int $total, string $base, array $query = [], string $noun = 'résultat(s)'): string
    {
        if ($totalPages <= 1) {
            return '';
        }
        $h = fn(string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $out = '<nav class="pagination" aria-label="Pagination"><span class="pagination-info">'
            . $total . ' ' . $h($noun) . ' — page ' . $page . ' sur ' . $totalPages . '</span><div class="pagination-links">';

        if ($page > 1) {
            $out .= '<a class="btn btn-secondary btn-sm" href="' . $h(self::pageUrl($base, $query, $page - 1)) . '">← Précédent</a>';
        }

        $pages = array_unique(array_filter(
            [1, $totalPages, $page - 2, $page - 1, $page, $page + 1, $page + 2],
            fn($p) => $p >= 1 && $p <= $totalPages
        ));
        sort($pages);
        $prev = 0;
        foreach ($pages as $p) {
            if ($prev && $p - $prev > 1) {
                $out .= '<span class="pagination-gap">…</span>';
            }
            $out .= '<a class="pagination-page' . ($p === $page ? ' is-active' : '') . '" href="' . $h(self::pageUrl($base, $query, $p)) . '"'
                . ($p === $page ? ' aria-current="page"' : '') . '>' . $p . '</a>';
            $prev = $p;
        }

        if ($page < $totalPages) {
            $out .= '<a class="btn btn-secondary btn-sm" href="' . $h(self::pageUrl($base, $query, $page + 1)) . '">Suivant →</a>';
        }
        return $out . '</div></nav>';
    }
}
