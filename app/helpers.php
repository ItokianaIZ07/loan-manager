<?php
declare(strict_types=1);

/**
 * Rend une vue dans un layout Flight.
 * Le moteur PHP natif intégré à Flight est utilisé ici pour garder les vues en .php.
 */
function render_page(string $view, array $data = [], string $layout = 'layouts/app.php'): void
{
    Flight::render($view, $data, 'content');
    Flight::render($layout, $data);
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function current_user(): array
{
    return $_SESSION['user'] ?? [
        'id' => 1,
        'first_name' => 'Doneli',
        'last_name' => 'Utilisateur',
        'email' => 'utilisateur@universite.mg',
        'role' => 'ETUDIANT'
    ];
}
