<?php

namespace app\services;

use Flight;

/** Réponses d'erreur HTTP rendues avec les vues du projet. */
class Http
{
    public static function forbidden(): void
    {
        Flight::response()->status(403);
        render_page('errors/403.php', ['title' => 'Accès refusé'], 'layouts/auth.php');
    }

    public static function notFound(): void
    {
        Flight::response()->status(404);
        render_page('errors/404.php', ['title' => 'Page introuvable'], 'layouts/auth.php');
    }

    /** N'accepte que les chemins internes (évite les redirections ouvertes). */
    public static function safeBack(?string $path, string $fallback): string
    {
        $path = (string) $path;
        if ($path !== '' && $path[0] === '/' && !str_starts_with($path, '//') && !str_contains($path, "\n")) {
            return $path;
        }
        return $fallback;
    }
}
