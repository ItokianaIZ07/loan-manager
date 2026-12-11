<?php
require_once __DIR__ . '/../partials/helpers.php';

$currentUser = ui_user($currentUser ?? null);
$isStaff = ui_is_staff($currentUser);
// $isAdmin est envoyé par RequestController::show() ; repli sur le rôle de la session.
$isAdmin = $isAdmin ?? ui_is_admin($currentUser);
$pending = ($request['status'] ?? '') === 'EN_ATTENTE';
$requesterName = trim(($request['first_name'] ?? '') . ' ' . ($request['last_name'] ?? ''));
$items = $request['items'] ?? [];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Demande #<?= (int) $request['id'] ?></p>
        <h1>Détail de la demande</h1>
        <p class="subtitle"><?= ui_badge($request['status']) ?> &nbsp; Envoyée le <?= e((string) $request['requested_at']) ?><?= $isAdmin && $requesterName !== '' ? ' par ' . e($requesterName) : '' ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/requests"><?= ui_icon('arrow-left') ?> <?= $isAdmin ? 'Toutes les demandes' : 'Mes demandes' ?></a>
        <?php if ($isStaff): ?>
            <a class="btn btn-secondary" href="/management/loan-request/<?= (int) $request['id'] ?>/edit"><?= ui_icon('edit') ?> Corriger</a>
        <?php endif; ?>
        <?php if ($isAdmin && $pending): ?>
            <button class="btn btn-outline-danger" type="button" data-modal-open="refuse-modal" data-action="/requests/<?= (int) $request['id'] ?>/decision" data-ref="la demande #<?= (int) $request['id'] ?>"><?= ui_icon('x') ?> Refuser</button>
            <form method="post" action="/requests/<?= (int) $request['id'] ?>/decision" data-confirm="Des exemplaires disponibles seront attribués automatiquement et l'emprunt sera créé." data-confirm-title="Accepter la demande #<?= (int) $request['id'] ?> ?" data-confirm-button="Accepter et créer l'emprunt">
                <button class="btn btn-success" type="submit" name="decision" value="ACCEPTER"><?= ui_icon('check') ?> Accepter et attribuer</button>
            </form>
        <?php endif; ?>
        <?php if (!$isAdmin && $pending): ?>
            <form method="post" action="/requests/<?= (int) $request['id'] ?>/cancel" data-confirm="La demande sera annulée et ne sera plus examinée." data-confirm-title="Annuler la demande #<?= (int) $request['id'] ?> ?" data-confirm-button="Annuler la demande" data-confirm-tone="danger">
                <button class="btn btn-outline-danger" type="submit">Annuler cette demande</button>
            </form>
        <?php endif; ?>
    </div>
</header>

<?php if (!empty($request['rejection_reason'])): ?>
    <div class="alert alert-error" role="alert"><?= ui_icon('alert') ?><div class="alert-body"><strong>Demande refusée.</strong> Motif : <?= e((string) $request['rejection_reason']) ?></div></div>
<?php endif; ?>

<div class="grid grid-main-wide">
    <section class="card">
        <div class="card-header"><h2>Matériels demandés</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Équipement</th><th>Quantité</th><?php if ($isStaff): ?><th></th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><strong><?= e((string) $item['equipment_name']) ?></strong></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <?php if ($isStaff): ?>
                            <td class="actions"><a class="row-link" href="/management/loan-request-item/<?= (int) $item['id'] ?>/edit">Modifier <?= ui_icon('arrow-right', 'icon-sm') ?></a></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <aside>
        <section class="card">
            <div class="card-header"><h2>Informations</h2></div>
            <div class="card-body">
                <dl class="kv">
                    <?php if ($isAdmin): ?><div class="kv-row"><dt>Demandeur</dt><dd><?= e($requesterName) ?><?= !empty($request['username']) ? ' (' . e((string) $request['username']) . ')' : '' ?></dd></div><?php endif; ?>
                    <div class="kv-row"><dt>Soumise le</dt><dd><?= e((string) $request['requested_at']) ?></dd></div>
                    <div class="kv-row"><dt>Emprunt souhaité</dt><dd><?= e((string) $request['borrow_date']) ?></dd></div>
                    <div class="kv-row"><dt>Retour prévu</dt><dd><?= e((string) $request['return_date']) ?></dd></div>
                    <div class="kv-row"><dt>Motif</dt><dd><?= e((string) $request['reason']) ?></dd></div>
                </dl>
            </div>
            <?php if (($request['loan_id'] ?? null) !== null): ?>
                <div class="card-footer"><a class="btn btn-primary btn-block" href="/loans/<?= (int) $request['loan_id'] ?>">Voir le prêt attribué #<?= (int) $request['loan_id'] ?></a></div>
            <?php endif; ?>
        </section>
    </aside>
</div>

<?php if ($isAdmin && $pending): ?>
    <?php require __DIR__ . '/../partials/refuse_modal.php'; ?>
<?php endif; ?>
