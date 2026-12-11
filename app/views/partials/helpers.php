<?php
/**
 * Petites fonctions d'affichage utilisées par les vues.
 *
 * Elles ne lisent RIEN dans la base : elles se contentent de mettre en forme
 * les valeurs que les contrôleurs envoient déjà aux vues. Elles remplacent
 * app\services\Format, qui n'existe pas dans le projet de référence.
 * Chaque fonction est protégée par function_exists() : le fichier peut être
 * inclus (require_once) depuis n'importe quelle vue ou layout.
 */

if (!function_exists('ui_h')) {
    function ui_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('ui_first_upper')) {
    /** Première lettre en majuscule (UTF-8 si mbstring est disponible). */
    function ui_first_upper(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        return function_exists('mb_substr')
            ? mb_strtoupper(mb_substr($value, 0, 1))
            : strtoupper(substr($value, 0, 1));
    }
}

if (!function_exists('ui_icon')) {
    /** Icône du sprite défini dans partials/icons.php */
    function ui_icon(string $name, string $class = ''): string
    {
        return '<svg class="' . ui_h(trim('icon ' . $class)) . '" aria-hidden="true" focusable="false"><use href="#i-' . ui_h($name) . '"></use></svg>';
    }
}

if (!function_exists('ui_user')) {
    /** Utilisateur connecté : variable $currentUser du contrôleur, sinon la session. */
    function ui_user($currentUser = null): array
    {
        if (is_array($currentUser) && $currentUser) {
            return $currentUser;
        }
        return is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : [];
    }
}

if (!function_exists('ui_is_admin')) {
    function ui_is_admin(array $user): bool
    {
        return ($user['role_label'] ?? '') === 'ADMINISTRATEUR';
    }
}

if (!function_exists('ui_is_staff')) {
    /** Même règle que les routes : \app\services\Access::isStaff() */
    function ui_is_staff(array $user): bool
    {
        return \app\services\Access::isStaff($user ?: null);
    }
}

if (!function_exists('ui_initials')) {
    function ui_initials(array $user): string
    {
        $out = ui_first_upper((string) ($user['first_name'] ?? '')) . ui_first_upper((string) ($user['last_name'] ?? ''));
        return $out !== '' ? $out : 'U';
    }
}

if (!function_exists('ui_full_name')) {
    function ui_full_name(array $user): string
    {
        return trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
    }
}

if (!function_exists('ui_humanize')) {
    /** EN_ATTENTE -> En attente (repli quand le libellé n'est pas connu) */
    function ui_humanize(string $value): string
    {
        $value = trim(str_replace('_', ' ', $value));
        if ($value === '') {
            return '—';
        }
        if (function_exists('mb_strtolower')) {
            $value = mb_strtolower($value);
            return mb_strtoupper(mb_substr($value, 0, 1)) . mb_substr($value, 1);
        }
        return ucfirst(strtolower($value));
    }
}

if (!function_exists('ui_status_label')) {
    function ui_status_label(?string $status): string
    {
        static $map = [
            'EN_ATTENTE' => 'En attente',
            'ACCEPTEE'   => 'Acceptée',
            'REFUSEE'    => 'Refusée',
            'ANNULEE'    => 'Annulée',
            'EN_COURS'   => 'En cours',
            'TERMINE'    => 'Terminé',
            'EN_RETARD'  => 'En retard',
            'DISPONIBLE' => 'Disponible',
            'EMPRUNTE'   => 'Emprunté',
            'MAINTENANCE' => 'En maintenance',
            'RETIRE'     => 'Retiré',
            'NEUF'       => 'Neuf',
            'BON'        => 'Bon état',
            'ENDOMMAGE'  => 'Endommagé',
        ];
        $status = (string) $status;
        return $map[strtoupper($status)] ?? ui_humanize($status);
    }
}

if (!function_exists('ui_role_label')) {
    function ui_role_label(?string $role): string
    {
        static $map = [
            'ADMINISTRATEUR' => 'Administrateur',
            'ETUDIANT'       => 'Étudiant',
            'ENSEIGNANT'     => 'Enseignant',
        ];
        $role = (string) $role;
        return $map[strtoupper($role)] ?? ui_humanize($role);
    }
}

if (!function_exists('ui_tone')) {
    function ui_tone(string $status): string
    {
        $s = strtoupper($status);
        foreach (['REFUS', 'RETARD', 'ENDOMMAG', 'RETIR', 'ANNUL', 'INACTIF', 'HORS', 'PERDU'] as $k) {
            if (str_contains($s, $k)) { return 'danger'; }
        }
        foreach (['ATTENTE', 'MAINTENANCE'] as $k) {
            if (str_contains($s, $k)) { return 'warning'; }
        }
        foreach (['DISPONIBLE', 'ACCEPT', 'TERMIN', 'NEUF', 'BON', 'ACTIF', 'RENDU'] as $k) {
            if (str_contains($s, $k)) { return 'success'; }
        }
        foreach (['COURS', 'EMPRUNT'] as $k) {
            if (str_contains($s, $k)) { return 'info'; }
        }
        return 'neutral';
    }
}

if (!function_exists('ui_badge')) {
    /** Pastille de statut : la valeur brute vient de la base, le libellé est seulement mis en forme. */
    function ui_badge(?string $status, ?string $label = null, ?string $tone = null): string
    {
        $status = (string) $status;
        $tone = $tone ?? ui_tone($status);
        return '<span class="badge badge-' . ui_h($tone) . '">' . ui_h($label ?? ui_status_label($status)) . '</span>';
    }
}

if (!function_exists('ui_date')) {
    function ui_date($value, bool $withTime = false): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '—';
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return $value;
        }
        return date($withTime ? 'd/m/Y à H:i' : 'd/m/Y', $ts);
    }
}

if (!function_exists('ui_money')) {
    function ui_money($value): string
    {
        if ($value === null || $value === '') {
            return 'Non renseigné';
        }
        $n = (float) $value;
        $decimals = abs($n - round($n)) < 0.005 ? 0 : 2;
        return number_format($n, $decimals, ',', ' ') . ' Ar';
    }
}

if (!function_exists('ui_page_url')) {
    function ui_page_url(string $base, array $query, int $page): string
    {
        $query = array_filter($query, static fn($v) => $v !== null && $v !== '');
        if ($page > 1) {
            $query['page'] = $page;
        } else {
            unset($query['page']);
        }
        return $base . ($query ? '?' . http_build_query($query) : '');
    }
}

if (!function_exists('ui_pagination')) {
    /** Pagination : $page / $totalPages / $total viennent du contrôleur. */
    function ui_pagination(int $page, int $totalPages, int $total, string $base, array $query = [], string $noun = 'résultat(s)'): string
    {
        if ($totalPages <= 1) {
            return '';
        }
        $html = '<nav class="pagination" aria-label="Pagination">';
        $html .= '<span class="pagination-info">' . $total . ' ' . ui_h($noun) . ' — Page ' . $page . ' / ' . $totalPages . '</span>';
        $html .= '<div class="pagination-links">';
        if ($page > 1) {
            $html .= '<a class="btn btn-sm btn-secondary" href="' . ui_h(ui_page_url($base, $query, $page - 1)) . '">← Précédent</a>';
        }
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        for ($p = $start; $p <= $end; $p++) {
            $html .= '<a class="pagination-page' . ($p === $page ? ' is-active' : '') . '"'
                . ($p === $page ? ' aria-current="page"' : '')
                . ' href="' . ui_h(ui_page_url($base, $query, $p)) . '">' . $p . '</a>';
        }
        if ($page < $totalPages) {
            $html .= '<a class="btn btn-sm btn-secondary" href="' . ui_h(ui_page_url($base, $query, $page + 1)) . '">Suivant →</a>';
        }
        return $html . '</div></nav>';
    }
}
