<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<?php
$peutGerer = in_array($role, ['admin', 'bibliothecaire'], true);
$peutPreter = in_array($role, ['admin', 'bibliothecaire', 'adherent'], true);
?>

<div class="container-fluid">

    <!-- En-tête -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <h1>Détails du livre</h1>

        <a href="/livres" class="btn btn-outline-secondary">
            Retour au catalogue
        </a>

    </div>

    <!-- Actions -->
    <div class="d-flex gap-2 mb-4">

        <?php if ($peutGerer) { ?>

            <a href="/gestion/livres/<?= $livre['id'] ?>/modifier" class="btn btn-warning">
                Modifier
            </a>

            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalConfirmation"
                data-action="/gestion/livres/<?= (int) $livre['id'] ?>/supprimer"
                data-titre="<?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>">
                Supprimer
            </button>

        <?php } ?>

        <?php if ($peutPreter && $livre['exemplaires_disponibles'] > 0) { ?>

            <?php if ($aDejaEmprunte) { ?>

                <button type="button" class="btn btn-secondary" disabled>
                    Déjà emprunté
                </button>

            <?php } else { ?>

                <a href="/prets/nouveau?livre=<?= (int) $livre['id'] ?>" class="btn btn-success">
                    Emprunter
                </a>

            <?php } ?>

        <?php } ?>

    </div>

    <!-- Informations générales -->
    <div class="card mb-4">

        <div class="card-header bg-primary text-white">
            Informations générales
        </div>

        <div class="card-body">

            <h2 class="card-title mb-3">
                <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <p>
                <strong>ISBN :</strong>
                <?= htmlspecialchars($livre['isbn'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Auteur :</strong>
                <?= htmlspecialchars(
                    $livre['prenom_auteur'] . ' ' . $livre['nom_auteur'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

            <p>
                <strong>Genre :</strong>
                <?= htmlspecialchars($livre['nom_genre'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Année de publication :</strong>
                <?= htmlspecialchars((string) $livre['annee'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Nombre d'exemplaires :</strong>
                <?= (int) $livre['nombre_exemplaires'] ?>
            </p>

            <p>
                <strong>Exemplaires disponibles :</strong>

                <span class="badge <?= $livre['exemplaires_disponibles'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                    <?= (int) $livre['exemplaires_disponibles'] ?>
                </span>

            </p>

            <hr>

            <h5>Résumé</h5>

            <p>
                <?= nl2br(htmlspecialchars(
                    $livre['resume'] ?? 'Aucun résumé disponible.',
                    ENT_QUOTES,
                    'UTF-8'
                )) ?>
            </p>

        </div>

    </div>

    <!-- Historique des prêts : réservé aux utilisateurs connectés -->
    <?php if ($role !== 'visiteur') { ?>

        <div class="card mb-4">

            <div class="card-header bg-dark text-white">
                Historique des prêts
            </div>

            <div class="card-body">

                <?php if (count($historiquePrets) > 0) { ?>

                    <div class="table-responsive">

                        <table class="table table-striped align-middle">

                            <thead>
                                <tr>
                                    <th>Adhérent</th>
                                    <th>Date d'emprunt</th>
                                    <th>Retour prévu</th>
                                    <th>Retour effectif</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($historiquePrets as $pret) { ?>

                                    <tr>

                                        <td>
                                            <?= htmlspecialchars(
                                                $pret['prenom_adherent'] . ' ' . $pret['nom_adherent'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($pret['date_emprunt'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($pret['date_retour_prevue'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $pret['date_retour_effective'] ?? 'Non retourné',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="badge bg-secondary">
                                                <?= htmlspecialchars($pret['statut'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>

                <?php } else { ?>

                    <div class="alert alert-info mb-0">
                        Aucun prêt enregistré pour ce livre.
                    </div>

                <?php } ?>

            </div>

        </div>

    <?php } ?>

</div>

<?php require __DIR__ . '/../layouts/modal_confirmation.php'; ?>

<script nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>">
    const modalConfirmation = document.getElementById('modalConfirmation');

    modalConfirmation.addEventListener('show.bs.modal', function (event) {
        const bouton = event.relatedTarget;

        const action = bouton.getAttribute('data-action');
        const titre = bouton.getAttribute('data-titre');

        document.getElementById('formConfirmation').action = action;

        document.getElementById('modalConfirmationMessage').textContent =
            'Voulez-vous vraiment supprimer « ' + titre + ' » ?';
    });
</script>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>