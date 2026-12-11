<?php
require_once __DIR__ . '/../partials/helpers.php';

// Variables de EquipmentController::units() : $equipment et $units (id, condition, status).
$units = $units ?? [];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Gestion du parc · <?= e((string) $equipment['name']) ?></p>
        <h1>Inventaire des exemplaires</h1>
        <p class="subtitle">Chaque unité physique possède son propre identifiant.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/equipments/<?= (int) $equipment['id'] ?>"><?= ui_icon('arrow-left') ?> Fiche équipement</a>
    </div>
</header>

<section class="card">
    <?php if (empty($units)): ?>
        <div class="empty-state"><div class="empty-icon"><?= ui_icon('layers') ?></div><h3>Aucun exemplaire</h3><p>Aucun exemplaire enregistré. Ajoutez-en depuis la fiche de l'équipement.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Identifiant</th><th>Équipement</th><th>État</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($units as $u): ?>
                    <tr>
                        <td><strong class="mono">#<?= (int) $u['id'] ?></strong></td>
                        <td><?= e((string) $equipment['name']) ?></td>
                        <td><?= ui_badge($u['condition']) ?></td>
                        <td><?= ui_badge($u['status']) ?></td>
                        <td class="actions"><a class="row-link" href="/management/equipment-unit/<?= (int) $u['id'] ?>/edit">Modifier <?= ui_icon('arrow-right', 'icon-sm') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
