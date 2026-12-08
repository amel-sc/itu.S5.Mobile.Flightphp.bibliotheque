<?php require __DIR__ . '/../layouts/html-head.php' ?>

<?php $e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8'); ?>

<div class="container-fluid">
     <!-- En-tête -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Liste des utilisateurs</h1>

        <?php if (in_array($role, ['admin'], true)) { ?>
            <a href="/user/form" class="btn btn-success">
                Ajouter un utilisateur
            </a>
        <?php } ?>
    </div>

    <?php if (!empty($erreur)) { ?>
        <div class="alert alert-danger" role="alert"><?= $e($erreur) ?></div>
    <?php } ?>

    <?php if (!empty($succes)) { ?>
        <div class="alert alert-success" role="alert"><?= $e($succes) ?></div>
    <?php } ?>

    <?php if (count($utilisateurs) > 0) { ?>

        <!-- Tableau des utilisateurs -->
        <div class="table-responsive">

            <table class="table table-striped table-hover align-middle">

                <thead class="table-dark">
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Nom</th>
                        <th scope="col">Email</th>
                        <th scope="col">Rôle</th>
                        <th scope="col">Langue</th>
                        <th scope="col">Date de création</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($utilisateurs as $utilisateur) { ?>

                        <?php $status = $e($utilisateur['deleted_at']) ? 'Supprimer' : 'Actif' ?>

                        <tr>
                            <th scope="row"><?= $e($utilisateur['id']) ?></th>
                            <td><?= $e($utilisateur['nom']) ?> <?= $e($utilisateur['prenom']) ?></td>
                            <td><?= $e($utilisateur['email']) ?></td>
                            <td><?= $e($utilisateur['role']) ?></td>
                            <td><?= $e($utilisateur['langue']) ?></td>
                            <td><?= $e($utilisateur['date_creation']) ?></td>
                            <td>
                                <?php if ($status === 'Actif') { ?>
                                    <span class="badge text-bg-success"><?= $status ?></span>
                                <?php } else { ?>
                                    <span class="badge text-bg-danger"><?= $status ?></span>
                                <?php } ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <a href="/user/<?= $e($utilisateur['id']) ?>" class="btn btn-sm btn-outline-primary">
                                        Détails
                                    </a>
                                    <?php if ($status == 'Actif') { ?>
                                        <form id="formConfirmation" action="/user/<?= $e($utilisateur['id']) ?>/delete" method="post">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                Supprimer
                                            </button>
                                        </form>
                                    <?php } else { ?>
                                        <form id="formConfirmation" action="/user/<?= $e($utilisateur['id']) ?>/restore" method="post">
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                Restaurer
                                            </button>
                                        </form>
                                    <?php } ?>
                                </div>
                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    <?php } else { ?>

        <div class="alert alert-info">
            Aucun utilisateur trouvé.
        </div>

    <?php } ?>
</div>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>
