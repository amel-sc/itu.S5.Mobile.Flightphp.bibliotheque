<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<?php
/**
 * Corbeille : éléments dont deleted_at est rempli.
 * Livres : bibliothécaire et administrateur. Utilisateurs et suppression
 * définitive : administrateur uniquement.
 *
 * @var list<array<string, mixed>> $livres        fournis par CorbeilleController::index()
 * @var list<array<string, mixed>> $utilisateurs  vide si l'utilisateur n'est pas administrateur
 * @var bool $estAdmin
 * @var string $nonce
 */
$e = fn($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
?>

<div class="container-fluid">

    <div class="mb-4">
        <h1>Corbeille</h1>
        <p class="page-soustitre mb-0">
            Éléments supprimés : ils peuvent être restaurés<?= $estAdmin ? ' ou supprimés définitivement' : '' ?>.
        </p>
    </div>

    <!-- Livres -->
    <h2 class="h4 mt-4">Livres (<?= count($livres) ?>)</h2>

    <?php if (count($livres) > 0) { ?>

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th scope="col">Titre</th>
                        <th scope="col">ISBN</th>
                        <th scope="col">Auteur</th>
                        <th scope="col">Supprimé le</th>
                        <th scope="col">Prêts</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($livres as $livre) { ?>
                        <tr>
                            <td><?= $e($livre['titre']) ?></td>
                            <td class="text-nowrap"><?= $e($livre['isbn']) ?></td>
                            <td><?= $e(trim($livre['prenom_auteur'] . ' ' . $livre['nom_auteur'])) ?></td>
                            <td class="text-nowrap"><?= $e($livre['supprime_le']) ?></td>
                            <td><?= (int) $livre['nb_prets'] ?></td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="/corbeille/livres/<?= (int) $livre['id'] ?>/restaurer"
                                    class="d-inline">
                                    <button type="submit" class="btn btn-sm btn-success">Restaurer</button>
                                </form>

                                <?php if ($estAdmin) { ?>
                                    <?php if ((int) $livre['nb_prets'] === 0) { ?>
                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal"
                                            data-bs-target="#modalConfirmation"
                                            data-action="/corbeille/livres/<?= (int) $livre['id'] ?>/supprimer"
                                            data-titre="<?= $e($livre['titre']) ?>">
                                            Supprimer définitivement
                                        </button>
                                    <?php } else { ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                            title="Ce livre apparaît dans des prêts : il est gardé pour l'historique.">
                                            Gardé (historique des prêts)
                                        </button>
                                    <?php } ?>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

    <?php } else { ?>

        <div class="alert alert-info">Aucun livre dans la corbeille.</div>

    <?php } ?>

    <?php if ($estAdmin) { ?>

        <!-- Utilisateurs (administrateur) -->
        <h2 class="h4 mt-5">Utilisateurs (<?= count($utilisateurs) ?>)</h2>

        <?php if (count($utilisateurs) > 0) { ?>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th scope="col">Nom</th>
                            <th scope="col">Email</th>
                            <th scope="col">Rôle</th>
                            <th scope="col">Supprimé le</th>
                            <th scope="col">Prêts</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($utilisateurs as $utilisateur) { ?>
                            <tr>
                                <td><?= $e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></td>
                                <td><?= $e($utilisateur['email']) ?></td>
                                <td><?= $e($utilisateur['role']) ?></td>
                                <td class="text-nowrap"><?= $e($utilisateur['supprime_le']) ?></td>
                                <td><?= (int) $utilisateur['nb_prets'] ?></td>
                                <td class="text-end text-nowrap">
                                    <form method="POST"
                                        action="/corbeille/utilisateurs/<?= (int) $utilisateur['id'] ?>/restaurer"
                                        class="d-inline">
                                        <button type="submit" class="btn btn-sm btn-success">Restaurer</button>
                                    </form>

                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal"
                                        data-bs-target="#modalConfirmation"
                                        data-action="/corbeille/utilisateurs/<?= (int) $utilisateur['id'] ?>/supprimer"
                                        data-titre="<?= $e($utilisateur['prenom'] . ' ' . $utilisateur['nom'] . ' (' . $utilisateur['email'] . ')') ?>">
                                        Supprimer définitivement
                                    </button>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <p class="small text-muted">
                Après une suppression définitive, les prêts de l'utilisateur restent dans l'historique avec son email.
            </p>

        <?php } else { ?>

            <div class="alert alert-info">Aucun utilisateur dans la corbeille.</div>

        <?php } ?>

    <?php } ?>

</div>

<?php if ($estAdmin) { ?>

    <?php require __DIR__ . '/../layouts/modal_confirmation.php'; ?>

    <script nonce="<?= $e($nonce) ?>">
        const modalConfirmation = document.getElementById('modalConfirmation');

        modalConfirmation.addEventListener('show.bs.modal', function (event) {
            const bouton = event.relatedTarget;

            document.getElementById('formConfirmation').action = bouton.getAttribute('data-action');

            document.getElementById('modalConfirmationMessage').textContent =
                'Supprimer définitivement « ' + bouton.getAttribute('data-titre') + ' » ? Cette action est irréversible.';
        });
    </script>

<?php } ?>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>
