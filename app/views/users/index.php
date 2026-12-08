<?php
$queryParams = $_GET;

$buildPageUrl = function (int $targetPage) use ($queryParams): string {
    $queryParams['page'] = $targetPage;
    return '/users?' . http_build_query($queryParams);
};
?>

<section class="page-heading">
    <div>
        <p class="eyebrow">COMPTES ET ACCÈS</p>
        <h1>Utilisateurs</h1>
        <p class="subtitle">
            Consultez et gérez les comptes de la plateforme.
        </p>
    </div>

    <a class="btn btn-primary" href="/users/create">
        ＋ Nouvel utilisateur
    </a>
</section>

<!-- RECHERCHE ET FILTRES -->
<section class="panel">
    <form method="GET" action="/users" class="filters-form">

        <div class="filter-search">
            <label for="search">Rechercher un utilisateur</label>
            <input
                type="search"
                id="search"
                name="search"
                placeholder="Nom, prénom, username, email..."
                value="<?= e($filters['search']) ?>"
            >
        </div>

        <div class="filter-group">
            <label for="role_id">Rôle</label>
            <select name="role_id" id="role_id">
                <option value="">Tous les rôles</option>

                <?php foreach ($roles as $role): ?>
                    <option
                        value="<?= (int) $role['id'] ?>"
                        <?= (string) $filters['role_id'] === (string) $role['id'] ? 'selected' : '' ?>
                    >
                        <?= e($role['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label for="department_id">Département</label>
            <select name="department_id" id="department_id">
                <option value="">Tous les départements</option>

                <?php foreach ($departments as $department): ?>
                    <option
                        value="<?= (int) $department['id'] ?>"
                        <?= (string) $filters['department_id'] === (string) $department['id'] ? 'selected' : '' ?>
                    >
                        <?= e($department['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label for="is_active">État du compte</label>
            <select name="is_active" id="is_active">
                <option value="">Tous les états</option>
                <option value="1"
                    <?= $filters['is_active'] === '1' ? 'selected' : '' ?>>
                    Actif
                </option>
                <option value="0"
                    <?= $filters['is_active'] === '0' ? 'selected' : '' ?>>
                    Inactif
                </option>
            </select>
        </div>

        <div class="filter-group">
            <label for="per_page">Résultats par page</label>
            <select name="per_page" id="per_page">
                <?php foreach ([5, 10, 20, 50] as $size): ?>
                    <option
                        value="<?= $size ?>"
                        <?= $perPage === $size ? 'selected' : '' ?>
                    >
                        <?= $size ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">
                Rechercher
            </button>

            <a href="/users" class="btn btn-secondary">
                Réinitialiser
            </a>
        </div>

    </form>
</section>

<!-- TABLEAU DES UTILISATEURS -->
<section class="panel">

    <div class="table-summary">
        <p>
            <strong><?= $total ?></strong>
            utilisateur(s) trouvé(s)
        </p>

        <p>
            Page <?= $page ?> sur <?= $totalPages ?>
        </p>
    </div>

    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>UTILISATEUR</th>
                    <th>NOM COMPLET</th>
                    <th>ADRESSE E-MAIL</th>
                    <th>RÔLE</th>
                    <th>DÉPARTEMENT</th>
                    <th>ÉTAT</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($users)): ?>

                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <strong>
                                    <?= e($user['username']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= e($user['first_name'] . ' ' . $user['last_name']) ?>
                            </td>

                            <td>
                                <?= e($user['email']) ?>
                            </td>

                            <td>
                                <?= e($user['role_label']) ?>
                            </td>

                            <td>
                                <?= e($user['department_name'] ?? 'Non attribué') ?>
                            </td>

                            <td>
                                <span class="status <?= (int) $user['is_active'] === 1 ? 'available' : 'unavailable' ?>">
                                    <?= (int) $user['is_active'] === 1 ? 'ACTIF' : 'INACTIF' ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    class="row-link"
                                    href="/users/<?= (int) $user['id'] ?>"
                                >
                                    Voir →
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty-state">
                            Aucun utilisateur ne correspond à votre recherche.
                        </td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- PAGINATION -->
    <?php if ($totalPages > 1): ?>

        <div class="pagination">

            <?php if ($page > 1): ?>
                <a href="<?= e($buildPageUrl($page - 1)) ?>"
                   class="pagination-link">
                    ← Précédent
                </a>
            <?php else: ?>
                <span class="pagination-link disabled">
                    ← Précédent
                </span>
            <?php endif; ?>

            <div class="pagination-pages">

                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                ?>

                <?php if ($startPage > 1): ?>
                    <a href="<?= e($buildPageUrl(1)) ?>"
                       class="pagination-link">1</a>

                    <?php if ($startPage > 2): ?>
                        <span class="pagination-dots">...</span>
                    <?php endif; ?>
                <?php endif; ?>

                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                    <a
                        href="<?= e($buildPageUrl($i)) ?>"
                        class="pagination-link <?= $i === $page ? 'active' : '' ?>"
                    >
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($endPage < $totalPages): ?>

                    <?php if ($endPage < $totalPages - 1): ?>
                        <span class="pagination-dots">...</span>
                    <?php endif; ?>

                    <a href="<?= e($buildPageUrl($totalPages)) ?>"
                       class="pagination-link">
                        <?= $totalPages ?>
                    </a>

                <?php endif; ?>

            </div>

            <?php if ($page < $totalPages): ?>
                <a href="<?= e($buildPageUrl($page + 1)) ?>"
                   class="pagination-link">
                    Suivant →
                </a>
            <?php else: ?>
                <span class="pagination-link disabled">
                    Suivant →
                </span>
            <?php endif; ?>

        </div>

    <?php endif; ?>

</section>
