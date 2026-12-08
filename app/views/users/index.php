<section class="page-heading">
    <div>
        <p class="eyebrow">COMPTES ET ACCÈS</p>
        <h1>Utilisateurs</h1>
        <p class="subtitle">Consultez et gérez les comptes de la plateforme.</p>
    </div><a class="btn btn-primary" href="/users/create">＋ Nouvel utilisateur</a>
</section>
<section class="panel">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>NOM</th>
                    <th>ADRESSE E-MAIL</th>
                    <th>RÔLE</th>
                    <th>ÉTAT</th>
                    <th></th>
                </tr>
            </thead>
            <tbody><?php foreach ($users as $user): ?>
                    <tr>
                        <td><strong><?= e($user['name']) ?></strong></td>
                        <td><?= e($user['email']) ?></td>
                        <td><?= e($user['role']) ?></td>
                        <td><span class="status available"><?= $user['active'] ? 'ACTIF' : 'INACTIF' ?></span></td>
                        <td><a class="row-link" href="/users/<?= (int) $user['id'] ?>">Voir →</a></td>
                    </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>