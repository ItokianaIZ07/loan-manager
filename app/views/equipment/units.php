<section class="page-heading">
    <div>
        <p class="eyebrow">GESTION DU PARC / <?= e($equipment['name']) ?></p>
        <h1>Inventaire des exemplaires</h1>
        <p class="subtitle">Chaque unité physique possède son propre identifiant.</p>
    </div>
    <a class="btn btn-secondary" href="/equipments/<?= (int) $equipment['id'] ?>">← Fiche équipement</a>
</section>
<section class="panel">
    <div class="table-scroll">
        <table>
            <thead><tr><th>IDENTIFIANT</th><th>ÉQUIPEMENT</th><th>ÉTAT</th><th>STATUT</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($units as $unit): ?>
                    <tr>
                        <td><strong>#<?= (int) $unit['id'] ?></strong></td>
                        <td><?= e($equipment['name']) ?></td>
                        <td><?= e($unit['condition']) ?></td>
                        <td><span class="status <?= e(strtolower($unit['status'])) ?>"><?= e($unit['status']) ?></span></td>
                        <td><a class="row-link" href="/management/equipment-unit/<?= (int) $unit['id'] ?>/edit">Modifier →</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$units): ?><tr><td colspan="5">Aucun exemplaire enregistré.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
