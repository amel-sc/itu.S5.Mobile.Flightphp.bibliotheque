<?php require __DIR__ . '/../layouts/html-head.php' ?>

<?php
$e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');

$champs = [
    'Nom' => $utilisateur['nom'],
    'Prénom' => $utilisateur['prenom'],
    'Email' => $utilisateur['email'],
    'Rôle' => $utilisateur['id_role'],
    'Langue' => $utilisateur['id_langue'],
    // CURRENT_TIMESTAMP de SQLite est en UTC
    'Inscrit le' => date('d/m/Y', strtotime($utilisateur['date_creation'])),
];
?>

<div class="container-fluid">
    <h1 class="mb-4">Profil utilisateur</h1>

    <div class="card col-12 col-lg-8 col-xl-6">
        <div class="card-header">
            <h2 class="h5 mb-0"><?= $e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></h2>
        </div>

        <div class="card-body">
            <dl class="row mb-0">
                <?php foreach ($champs as $libelle => $valeur) { ?>
                    <dt class="col-sm-4"><?= $e($libelle) ?></dt>
                    <dd class="col-sm-8"><?= $e($valeur) ?></dd>
                <?php } ?>
            </dl>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>