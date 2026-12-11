<?php

namespace app\services;

class NavigationTrail
{
    private const SESSION_KEY = 'nav_trail';
    private const MAX_ITEMS = 6;

    private const IGNORED_PATHS = [
        '/login',
        '/logout',
        '/register',
    ];

    private const LABELS = [
        '/dashboard'         => 'Tableau de bord',
        '/profile'           => 'Mon profil',
        '/equipments'        => 'Catalogue des équipements',
        '/equipments/create' => 'Nouvel équipement',
        '/loans'             => 'Emprunts',
        '/requests/manage'             => 'Demandes à traiter',
        '/requests/create'      => 'Nouvelle demande',
        '/users'             => 'Utilisateurs',
        '/users/create'      => 'Nouvel utilisateur',
    ];

    public static function record(string $requestUri, string $method = 'GET', ?string $currentTitle = null): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // On n'enregistre que les navigations GET (pas POST, ni requêtes AJAX de filtrage)
        $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
        if (strtoupper($method) !== 'GET' || $isAjax) {
            return;
        }

        $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
        if ($path === '/' || in_array($path, self::IGNORED_PATHS, true)) {
            return;
        }

        $query = parse_url($requestUri, PHP_URL_QUERY);
        $fullUrl = $path . ($query ? '?' . $query : '');
        $label = self::resolveLabel($path, $currentTitle);

        $trail = $_SESSION[self::SESSION_KEY] ?? [];

        // Si l'utilisateur revient sur une URL déjà présente, on coupe ce qui venait après
        foreach ($trail as $index => $item) {
            if (($item['path'] ?? '') === $path) {
                $trail = array_slice($trail, 0, $index);
                break;
            }
        }

        // Si on repart du tableau de bord, on réinitialise le fil à partir de lui
        if ($path === '/dashboard') {
            $trail = [];
        }

        $trail[] = [
            'path'  => $path,
            'url'   => $fullUrl,
            'label' => $label,
        ];

        // Garde au maximum MAX_ITEMS éléments
        if (count($trail) > self::MAX_ITEMS) {
            $trail = array_slice($trail, -self::MAX_ITEMS);
        }

        $_SESSION[self::SESSION_KEY] = array_values($trail);
    }

    public static function getTrail(?string $lastLabelOverride = null): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $trail = $_SESSION[self::SESSION_KEY] ?? [];
        if (empty($trail)) {
            return [['label' => 'Tableau de bord', 'url' => '/dashboard']];
        }

        if ($lastLabelOverride !== null && $lastLabelOverride !== '') {
            $lastIdx = count($trail) - 1;
            $trail[$lastIdx]['label'] = $lastLabelOverride;
        }

        return $trail;
    }

    private static function resolveLabel(string $path, ?string $currentTitle): string
    {
        if ($currentTitle !== null && trim($currentTitle) !== '') {
            return trim($currentTitle);
        }

        if (isset(self::LABELS[$path])) {
            return self::LABELS[$path];
        }

        // Ex. /equipments/12/edit -> "Modifier #12"
        if (preg_match('#^/([a-z]+)/([0-9]+)/edit$#', $path, $m)) {
            return 'Modifier #' . $m[2];
        }

        // Ex. /equipments/12 -> "Détail #12"
        if (preg_match('#^/([a-z]+)/([0-9]+)$#', $path, $m)) {
            return 'Détail #' . $m[2];
        }

        $lastSegment = basename($path);
        return $lastSegment !== '' ? ucfirst($lastSegment) : 'Page';
    }
}