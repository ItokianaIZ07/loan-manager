<?php $isStaff = $isStaff ?? false; ?>
<section class="page-heading"><div><p class="eyebrow">EMPRUNT / #<?= (int)$loan['id'] ?></p><h1>Détail de l'emprunt</h1></div><a class="btn btn-secondary" href="/loans">← <?= $isStaff ? 'Emprunts' : 'Mes emprunts' ?></a></section>
<section class="panel detail-panel"><div><span class="status <?= e(strtolower($loan['status'])) ?>"><?= e($loan['status']) ?></span>
<?php if ($isStaff): ?><p><b>Emprunteur :</b> <?= e($loan['borrower']) ?></p><?php endif; ?>
<p><b>Motif :</b> <?= e($loan['reason']) ?></p>
<p><b>Remis le :</b> <?= e($loan['borrowed']) ?></p><p><b>Retour prévu :</b> <?= e($loan['due']) ?></p></div></section>
<section class="panel"><div class="panel-heading"><h2>Exemplaires attribués</h2></div><div class="table-scroll"><table><thead><tr><th>CODE</th><th>ÉQUIPEMENT</th><th>ÉTAT ACTUEL</th><th>RETOUR</th></tr></thead><tbody><?php foreach ($loan['items'] as $item): ?><tr><td><?= e($item['code']) ?></td><td><?= e($item['name']) ?></td><td><?= e($item['condition']) ?></td><td><?= $item['returned'] ? 'Rendu' : 'En attente' ?></td></tr><?php endforeach; ?></tbody></table></div></section>
