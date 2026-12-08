<?php require __DIR__ . '/../layouts/html-head.php' ?>

<?php $e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8'); ?>

<div class="container-fluid">
     <!-- En-tête -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Liste des utilisateurs</h1>

        <?php if (in_array($role, ['admin'], true)) { ?>
            <a href="#" class="btn btn-success">
                Ajouter un utilisateur
            </a>
        <?php } ?>
    </div>

    <?php if (count($utilisateurs) > 0) { ?>

        <!-- Tableau des utilisateurs -->
        <div class="table-responsive">

            <table class="table table-striped table-hover align-middle">

                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Langue</th>
                        <th>Date de création</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($utilisateurs as $utilisateur) { ?>

                        <tr>
                            <td><?= $e($utilisateur['id']) ?></td>
                            <td><?= $e($utilisateur['nom']) ?> <?= $e($utilisateur['prenom']) ?></td>
                            <td><?= $e($utilisateur['email']) ?></td>
                            <td><?= $e($utilisateur['id_role']) ?></td>
                            <td><?= $e($utilisateur['id_langue']) ?></td>
                            <td><?= $e($utilisateur['date_creation']) ?></td>
                            <td>
                                <a href="#" class="btn btn-sm btn-outline-primary">
                                    Détails
                                </a>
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
