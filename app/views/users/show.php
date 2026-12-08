<section class="page-heading">
    <div>
        <p class="eyebrow">
            UTILISATEUR / #<?= (int) $user['id'] ?>
        </p>
        <h1>
            <?= e($user['first_name'] . ' ' . $user['last_name']) ?>
        </h1>
        <p class="subtitle">
            Consultez les informations détaillées de cet utilisateur.
        </p>
    </div>
    <a class="btn btn-secondary" href="/users">
        ← Utilisateurs
    </a>
</section>

<section class="panel detail-panel">

    <div class="user-profile-header">

        <span class="avatar avatar-large">
            <?= e(strtoupper(substr($user['first_name'], 0, 1))) ?>
        </span>

        <div class="user-profile-info">
            <h2>
                <?= e($user['first_name'] . ' ' . $user['last_name']) ?>
            </h2>

            <p>@<?= e($user['username']) ?></p>

            <span class="status <?= (int) $user['is_active'] === 1 ? 'available' : 'unavailable' ?>">
                <?= (int) $user['is_active'] === 1 ? 'COMPTE ACTIF' : 'COMPTE INACTIF' ?>
            </span>
        </div>

    </div>

    <div class="detail-divider"></div>

    <!-- INFORMATIONS PERSONNELLES -->
    <div class="detail-section">

        <h3>Informations personnelles</h3>

        <div class="detail-grid">

            <div class="detail-item">
                <span>Prénom</span>
                <strong><?= e($user['first_name']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Nom</span>
                <strong><?= e($user['last_name']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Nom d'utilisateur</span>
                <strong><?= e($user['username']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Adresse e-mail</span>
                <strong><?= e($user['email']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Téléphone</span>
                <strong>
                    <?= !empty($user['phone']) ? e($user['phone']) : 'Non renseigné' ?>
                </strong>
            </div>

            <div class="detail-item">
                <span>Numéro étudiant</span>
                <strong>
                    <?= !empty($user['student_number']) ? e($user['student_number']) : 'Non applicable' ?>
                </strong>
            </div>

        </div>
    </div>

    <div class="detail-divider"></div>

    <!-- INFORMATIONS PROFESSIONNELLES / ACADÉMIQUES -->
    <div class="detail-section">

        <h3>Informations organisationnelles</h3>

        <div class="detail-grid">

            <div class="detail-item">
                <span>Rôle</span>
                <strong><?= e($user['role_label']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Département</span>
                <strong>
                    <?= !empty($user['department_name'])
                        ? e($user['department_name'])
                        : 'Non affecté' ?>
                </strong>
            </div>

        </div>
    </div>

    <div class="detail-divider"></div>

    <!-- INFORMATIONS DU COMPTE -->
    <div class="detail-section">

        <h3>Informations du compte</h3>

        <div class="detail-grid">

            <div class="detail-item">
                <span>Identifiant utilisateur</span>
                <strong>#<?= (int) $user['id'] ?></strong>
            </div>

            <div class="detail-item">
                <span>État du compte</span>
                <strong>
                    <?= (int) $user['is_active'] === 1 ? 'Actif' : 'Inactif' ?>
                </strong>
            </div>

            <div class="detail-item">
                <span>Date de création</span>
                <strong>
                    <?= !empty($user['created_at'])
                        ? e(date('d/m/Y à H:i', strtotime($user['created_at'])))
                        : 'Non disponible' ?>
                </strong>
            </div>

        </div>
    </div>

</section>
