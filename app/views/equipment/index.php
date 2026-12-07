<?php
$cspNonce = $cspNonce ?? (\Flight::app()->get('csp_nonce') ?? '');

$search = trim((string) ($search ?? ''));
$selectedCategory = isset($selectedCategory) ? (int) $selectedCategory : null;
$onlyAvailable = $onlyAvailable ?? null;
$sortBy = (string) ($sortBy ?? 'id');
$sortDir = (string) ($sortDir ?? 'DESC');
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? 0);

$sessionUser = $_SESSION['user'] ?? [];
$currentRole = $currentUser['role_label'] ?? ($sessionUser['role_label'] ?? '');

$canCreateEquipment = $currentRole === 'ADMINISTRATEUR';

$hasActiveFilter = ($search !== '' || $selectedCategory !== null || $onlyAvailable !== null);

// Helper local pour construire les liens de pagination en gardant les filtres
$buildPageUrl = function (int $targetPage) use ($search, $selectedCategory, $onlyAvailable, $sortBy, $sortDir): string {
    $query = ['page' => $targetPage];
    if ($search !== '') {
        $query['search'] = $search;
    }
    if ($selectedCategory !== null) {
        $query['category'] = $selectedCategory;
    }
    if ($onlyAvailable !== null) {
        $query['available'] = $onlyAvailable ? '1' : '0';
    }
    if ($sortBy !== 'id') {
        $query['sort'] = $sortBy;
    }
    if (strtoupper($sortDir) !== 'DESC') {
        $query['dir'] = $sortDir;
    }
    return '/equipments?' . http_build_query($query);
};
?>

<section class="page-heading">
    <div>
        <p class="eyebrow">PARC UNIVERSITAIRE</p>
        <h1>Catalogue des équipements</h1>
        <p class="subtitle">Consultez les matériels et leur disponibilité avant de faire une demande.</p>
    </div>

    <?php if ($canCreateEquipment): ?>
        <div class="page-heading-actions">
            <a class="btn btn-primary" href="/equipments/create">
                <span aria-hidden="true">+</span>
                <span>Nouvel équipement</span>
            </a>
        </div>
    <?php endif; ?>
</section>

<form class="catalog-toolbar" method="get" action="/equipments">
    <input type="hidden" name="page" value="1">

    <label class="search-box">
        <span aria-hidden="true">⌕</span>
        <input type="search" name="search" placeholder="Rechercher un équipement..." value="<?= e($search) ?>">
    </label>

    <?php if (!empty($categories)): ?>
        <select class="catalog-select" name="category" aria-label="Filtrer par catégorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $category): ?>
                <?php $catId = (int) $category['id']; ?>
                <option value="<?= $catId ?>" <?= $selectedCategory === $catId ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>

    <select class="catalog-select" name="available" aria-label="Filtrer par disponibilité">
        <option value="" <?= $onlyAvailable === null ? 'selected' : '' ?>>Tous les états</option>
        <option value="1" <?= $onlyAvailable === true ? 'selected' : '' ?>>Disponibles uniquement</option>
        <option value="0" <?= $onlyAvailable === false ? 'selected' : '' ?>>Indisponibles</option>
    </select>

    <select class="catalog-select" name="sort" aria-label="Trier par">
        <option value="id" <?= $sortBy === 'id' ? 'selected' : '' ?>>Plus récents</option>
        <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?>>Nom (A–Z)</option>
        <option value="available_quantity" <?= $sortBy === 'available_quantity' ? 'selected' : '' ?>>Disponibilité</option>
        <option value="purchase_price" <?= $sortBy === 'purchase_price' ? 'selected' : '' ?>>Prix d'achat</option>
        <option value="purchase_date" <?= $sortBy === 'purchase_date' ? 'selected' : '' ?>>Date d'achat</option>
    </select>

    <button class="btn btn-secondary" type="submit">Rechercher</button>

    <?php if ($hasActiveFilter): ?>
        <a class="catalog-reset" href="/equipments">Réinitialiser</a>
    <?php endif; ?>
</form>
<div id="catalog-results">
    <?php if (empty($equipments)) { ?>
        <div class="panel catalog-empty">
            <p><strong>Aucun équipement trouvé</strong></p>
            <p>Essayez un autre mot-clé ou réinitialisez les filtres actifs.</p>
            <?php if ($canCreateEquipment): ?>
                <div style="margin-top: 12px;">
                    <a class="btn btn-primary" href="/equipments/create">+ Nouvel équipement</a>
                </div>
            <?php endif; ?>
        </div>
    <?php } else { ?>
        <section class="equipment-grid">
            <?php foreach ($equipments as $equipment) { ?>
                <?php
                $totalQty = max(1, (int) ($equipment['total_quantity'] ?? 1));
                $availQty = max(0, (int) ($equipment['available_quantity'] ?? 0));
                $ratio = min(100, max(0, ($availQty / $totalQty) * 100));

                if ($availQty === 0) {
                    $stockState = 'is-empty';
                    $stockLabel = 'Indisponible';
                } elseif ($availQty === 1 || $ratio <= 25) {
                    $stockState = 'is-low';
                    $stockLabel = 'Stock limité';
                } else {
                    $stockState = 'is-ok';
                    $stockLabel = 'Disponible';
                }
                ?>
                <article class="equipment-card <?= $stockState ?>">
                    <div class="equipment-visual">
                        <span class="equipment-icon" aria-hidden="true"><?= e($equipment['icon'] ?? '📦') ?></span>
                        <span class="stock-pill <?= $stockState ?>"><?= e($stockLabel) ?></span>
                    </div>

                    <div class="equipment-card-body">
                        <div class="equipment-meta">
                            <span class="category-tag"><?= e($equipment['category_name'] ?? 'Non classé') ?></span>
                            <?php if (!empty($equipment['purchase_price']) || $equipment['purchase_price'] === 0 || $equipment['purchase_price'] === 0.0): ?>
                                <span
                                    class="equipment-price"><?= number_format((float) $equipment['purchase_price'], 2, ',', ' ') ?>
                                    €</span>
                            <?php endif; ?>
                        </div>

                        <h2><?= e($equipment['name']) ?></h2>

                        <div class="stock-summary">
                            <span><strong><?= $availQty ?></strong> / <?= $totalQty ?> exemplaire(s) disponible(s)</span>
                            <span><?= (int) round($ratio) ?>%</span>
                        </div>

                        <div class="stock-bar" aria-hidden="true">
                            <div class="stock-bar-fill <?= $stockState ?>" style="width: <?= $ratio ?>%;"></div>
                        </div>

                        <div class="equipment-card-footer">
                            <a class="row-link" href="/equipments/<?= (int) $equipment['id'] ?>">
                                Consulter le matériel →
                            </a>
                        </div>
                    </div>
                </article>
            <?php } ?>
        </section>
        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Pagination des équipements">
                <span class="pagination-info">
                    <?= $total ?> équipement(s) — Page <?= $page ?> / <?= $totalPages ?>
                </span>

                <div class="pagination-links">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-secondary" href="<?= e($buildPageUrl($page - 1)) ?>">← Précédent</a>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a class="pagination-page <?= $p === $page ? 'is-active' : '' ?>" href="<?= e($buildPageUrl($p)) ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a class="btn btn-secondary" href="<?= e($buildPageUrl($page + 1)) ?>">Suivant →</a>
                    <?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    <?php } ?>
</div>
<script nonce="<?= e($cspNonce) ?>" defer>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('form.catalog-toolbar');
        const resultsContainer = document.getElementById('catalog-results');

        if (!form || !resultsContainer) return;

        const searchInput = form.querySelector('input[name="search"]');
        const categorySelect = form.querySelector('select[name="category"]');
        const availableSelect = form.querySelector('select[name="available"]');
        const sortSelect = form.querySelector('select[name="sort"]');
        const pageInput = form.querySelector('input[name="page"]');

        let debounceTimer = null;
        let activeController = null;

        const syncUrlFromForm = (targetPage = 1) => {
            const url = new URL(window.location.href);

            const searchVal = searchInput ? searchInput.value.trim() : '';
            const categoryVal = categorySelect ? categorySelect.value : '';
            const availableVal = availableSelect ? availableSelect.value : '';
            const sortVal = sortSelect ? sortSelect.value : 'id';

            if (searchVal !== '') {
                url.searchParams.set('search', searchVal);
            } else {
                url.searchParams.delete('search');
            }

            if (categoryVal !== '') {
                url.searchParams.set('category', categoryVal);
            } else {
                url.searchParams.delete('category');
            }

            if (availableVal !== '') {
                url.searchParams.set('available', availableVal);
            } else {
                url.searchParams.delete('available');
            }

            if (sortVal !== '' && sortVal !== 'id') {
                url.searchParams.set('sort', sortVal);
            } else {
                url.searchParams.delete('sort');
            }

            if (targetPage > 1) {
                url.searchParams.set('page', String(targetPage));
            } else {
                url.searchParams.delete('page');
            }

            window.history.replaceState({}, '', url);
            return url;
        };

        // Charge les résultats via fetch sans recharger la page
        const fetchAndRender = async (url) => {
            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();

            resultsContainer.style.opacity = '0.55';
            resultsContainer.style.pointerEvents = 'none';

            try {
                const response = await fetch(url.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: activeController.signal,
                });

                if (!response.ok) return;

                const html = await response.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextResults = doc.getElementById('catalog-results');

                if (nextResults) {
                    resultsContainer.innerHTML = nextResults.innerHTML;
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error('Erreur lors du filtrage des équipements :', error);
                }
            } finally {
                resultsContainer.style.opacity = '';
                resultsContainer.style.pointerEvents = '';
            }
        };

        const applyFilters = (targetPage = 1) => {
            if (pageInput) {
                pageInput.value = String(targetPage);
            }
            const url = syncUrlFromForm(targetPage);
            fetchAndRender(url);
        };

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    applyFilters(1);
                }, 300);
            });
        }

        [categorySelect, availableSelect, sortSelect].forEach((selectEl) => {
            if (!selectEl) return;
            selectEl.addEventListener('change', () => {
                clearTimeout(debounceTimer);
                applyFilters(1);
            });
        });

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            clearTimeout(debounceTimer);
            applyFilters(1);
        });

        const resetLink = form.querySelector('.catalog-reset');
        if (resetLink) {
            resetLink.addEventListener('click', (event) => {
                event.preventDefault();
                if (searchInput) searchInput.value = '';
                if (categorySelect) categorySelect.value = '';
                if (availableSelect) availableSelect.value = '';
                if (sortSelect) sortSelect.value = 'id';
                applyFilters(1);
            });
        }

        resultsContainer.addEventListener('click', (event) => {
            const pageLink = event.target.closest('.pagination a');
            if (!pageLink) return;

            event.preventDefault();
            const linkUrl = new URL(pageLink.href);
            const nextPage = parseInt(linkUrl.searchParams.get('page') || '1', 10);
            applyFilters(Number.isNaN(nextPage) ? 1 : nextPage);
        });
    });
</script>