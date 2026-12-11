<?php
require_once __DIR__ . '/../partials/helpers.php';

// ReturnController::index() envoie $returns (id, loan, date, received_by, items).
$returns = $returns ?? [];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Réception du matériel</p>
        <h1>Historique des retours</h1>
        <p class="subtitle">Consultez les retours enregistrés pour chaque emprunt.</p>
    </div>
    <div class="page-actions"><a class="btn btn-primary" href="/returns/create"><?= ui_icon('plus') ?> Enregistrer un retour</a></div>
</header>

<section class="card">
    <?php if (empty($returns)): ?>
        <div class="empty-state"><div class="empty-icon"><?= ui_icon('return') ?></div><h3>Aucun retour enregistré</h3><p>Les retours apparaîtront ici dès que du matériel sera rendu.</p><a class="btn btn-primary" href="/returns/create">Enregistrer un retour</a></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Retour</th><th>Emprunt</th><th>Date</th><th>Reçu par</th><th>Équipement(s)</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($returns as $r): ?>
                    <tr>
                        <td><strong>#<?= (int) $r['id'] ?></strong></td>
                        <td><a class="link" href="/loans/<?= (int) $r['loan'] ?>">#<?= (int) $r['loan'] ?></a></td>
                        <td class="nowrap"><?= e((string) $r['date']) ?></td>
                        <td><?= e((string) $r['received_by']) ?></td>
                        <td class="table-clip"><?= e((string) $r['items']) ?></td>
                        <td class="actions"><a class="row-link" href="/management/return-record/<?= (int) $r['id'] ?>/edit">Corriger <?= ui_icon('arrow-right', 'icon-sm') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (isset($totalPages)): ?>
            <?= ui_pagination((int) ($page ?? 1), (int) $totalPages, (int) ($total ?? count($returns)), '/returns', [], 'retour(s)') ?>
        <?php endif; ?>
    <?php endif; ?>
</section>
