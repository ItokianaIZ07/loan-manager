<section class="page-heading">
    <div>
        <p class="eyebrow">UTILISATEUR / #<?= (int) $user['id'] ?></p>
        <h1><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h1>
    </div><a class="btn btn-secondary" href="/users">← Utilisateurs</a>
</section>
<section class="panel detail-panel">
    <div><span class="avatar avatar-large"><?= e(strtoupper(substr($user['first_name'], 0, 1))) ?></span>
        <h2><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h2>
        <p><?= e($user['email']) ?></p>
        <p><b>Rôle :</b> <?= e($user['role']) ?></p>
        <p><b>Numéro étudiant :</b> <?= e($user['student_number']) ?></p>
    </div>
</section>