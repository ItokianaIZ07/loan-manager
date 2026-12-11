<?php
require_once __DIR__ . '/../partials/helpers.php';

// RequestController::review() envoie $requests (id, person, equipment, date).
$requests = $requests ?? [];
?>
<header class="page-header">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Demandes à traiter</h1>
        <p class="subtitle">L'acceptation attribue immédiatement les exemplaires disponibles et crée l'emprunt.</p>
    </div>
    <div class="page-actions"><a class="btn btn-secondary" href="/requests">Toutes les demandes</a></div>
</header>

<section class="card">
    <?php if (empty($requests)): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= ui_icon('check-circle') ?></div>
            <h3>Aucune demande en attente</h3>
            <p>Toutes les demandes ont été traitées.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Demandeur</th><th>Équipements</th><th>Emprunt souhaité</th><th class="actions">Décision</th></tr></thead>
                <tbody>
                <?php foreach ($requests as $r): ?>
                    <?php $person = (string) $r['person']; ?>
                    <tr>
                        <td>
                            <div class="cell-user"><span class="avatar avatar-sm"><?= e(ui_first_upper($person)) ?></span>
                                <div><a class="link" href="/requests/<?= (int) $r['id'] ?>"><?= e($person) ?></a><span class="cell-sub">Demande #<?= (int) $r['id'] ?></span></div>
                            </div>
                        </td>
                        <td class="table-clip"><?= e((string) $r['equipment']) ?></td>
                        <td class="nowrap"><?= e((string) $r['date']) ?></td>
                        <td class="actions">
                            <div class="inline-actions" style="justify-content:flex-end">
                                <a class="btn btn-sm btn-secondary" href="/requests/<?= (int) $r['id'] ?>">Détails</a>
                                <button class="btn btn-sm btn-outline-danger" type="button" data-modal-open="refuse-modal" data-action="/requests/<?= (int) $r['id'] ?>/decision" data-ref="la demande #<?= (int) $r['id'] ?>"><?= ui_icon('x', 'icon-sm') ?> Refuser</button>
                                <form method="post" action="/requests/<?= (int) $r['id'] ?>/decision" data-confirm="Des exemplaires seront attribués automatiquement à <?= e($person) ?> et l'emprunt sera créé." data-confirm-title="Accepter la demande #<?= (int) $r['id'] ?> ?" data-confirm-button="Accepter">
                                    <button class="btn btn-sm btn-success" type="submit" name="decision" value="ACCEPTER"><?= ui_icon('check', 'icon-sm') ?> Accepter et attribuer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../partials/refuse_modal.php'; ?>
