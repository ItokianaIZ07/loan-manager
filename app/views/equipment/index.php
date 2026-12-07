<section class="page-heading"><div><p class="eyebrow">PARC UNIVERSITAIRE</p><h1>Catalogue des équipements</h1><p class="subtitle">Consultez les matériels et leur disponibilité avant de faire une demande.</p></div></section>
<form class="toolbar" method="get" action="/equipments"><label class="search-box">⌕ <input type="search" name="search" placeholder="Rechercher un équipement..." value="<?= e($search ?? '') ?>"></label><button class="btn btn-secondary">Rechercher</button></form>
<section class="equipment-grid">
<?php foreach ($equipments as $equipment): ?>
<article class="equipment-card"><div class="equipment-visual"><?= e($equipment['icon']) ?></div><div class="equipment-card-body"><span class="category-tag"><?= e($equipment['category_name']) ?></span><h2><?= e($equipment['name']) ?></h2><p><?= (int)$equipment['available_quantity'] ?> exemplaire(s) disponible(s) sur <?= (int)$equipment['total_quantity'] ?></p><a class="row-link" href="/equipments/<?= (int)$equipment['id'] ?>">Consulter le matériel →</a></div></article>
<?php endforeach; ?>
</section>
