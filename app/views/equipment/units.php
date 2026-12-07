<section class="page-heading"><div><p class="eyebrow">GESTION DU PARC</p><h1>Inventaire des exemplaires</h1><p class="subtitle">Chaque exemplaire physique possède son propre code d'inventaire.</p></div></section>
<section class="panel"><div class="table-scroll"><table><thead><tr><th>CODE INVENTAIRE</th><th>ÉQUIPEMENT</th><th>ÉTAT</th><th>STATUT</th></tr></thead><tbody>
<?php foreach ($units as $unit): ?><tr><td><strong><?= e($unit['code']) ?></strong></td><td><?= e($unit['equipment']) ?></td><td><?= e($unit['condition']) ?></td><td><span class="status <?= e(strtolower($unit['status'])) ?>"><?= e($unit['status']) ?></span></td></tr><?php endforeach; ?>
</tbody></table></div></section>
