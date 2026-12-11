<?php
require_once __DIR__ . '/../partials/helpers.php';

$currentUser = ui_user($currentUser ?? null);
// $isAdmin est envoyé par RequestController::index() ; repli sur le rôle de la session.
$isAdmin = $isAdmin ?? ui_is_admin($currentUser);
$requests = $requests ?? [];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Suivi</p>
        <h1><?= $isAdmin ? 'Toutes les demandes' : 'Mes demandes de matériel' ?></h1>
        <p class="subtitle"><?= $isAdmin ? "Consultez l'état de toutes les demandes de prêt." : "Suivez l'avancement de chacune de vos demandes." ?></p>
    </div>
    <div class="page-actions">
        <?php if ($isAdmin): ?><a class="btn btn-secondary" href="/requests/manage"><?= ui_icon('check-circle') ?> Demandes à traiter</a><?php endif; ?>
        <a class="btn btn-primary" href="/requests/create"><?= ui_icon('plus') ?> Nouvelle demande</a>
    </div>
</header>

<section class="card">
    <?php if (empty($requests)): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= ui_icon('clipboard') ?></div>
            <h3>Aucune demande enregistrée</h3>
            <p>Parcourez le catalogue et envoyez une demande d'emprunt.</p>
            <a class="btn btn-primary" href="/requests/create"><?= ui_icon('plus') ?> Nouvelle demande</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Référence</th><?php if ($isAdmin): ?><th>Demandeur</th><?php endif; ?><th>Date</th><th>Équipements</th><th>Retour prévu</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td><strong>#<?= (int) $r['id'] ?></strong></td>
                        <?php if ($isAdmin): ?><td><?= e(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?></td><?php endif; ?>
                        <td><?= e((string) $r['date']) ?></td>
                        <td class="table-clip"><?= e((string) $r['items']) ?></td>
                        <td><?= e((string) $r['return']) ?></td>
                        <td><?= ui_badge($r['status']) ?></td>
                        <td class="actions"><a class="row-link" href="/requests/<?= (int) $r['id'] ?>">Détails <?= ui_icon('arrow-right', 'icon-sm') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (isset($totalPages)): ?>
            <?= ui_pagination((int) ($page ?? 1), (int) $totalPages, (int) ($total ?? count($requests)), '/requests', [], 'demande(s)') ?>
        <?php endif; ?>
    <?php endif; ?>
</section>
