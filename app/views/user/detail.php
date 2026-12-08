<?php require __DIR__ . '/../layouts/html-head.php' ?>

<?php
$e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');

$champs = [
    'Nom' => $utilisateur['nom'],
    'Prénom' => $utilisateur['prenom'],
    'Email' => $utilisateur['email'],
    'Rôle' => $utilisateur['role'],
    'Langue' => $utilisateur['langue'],
    'Statut' => $utilisateur['deleted_at'],
    // CURRENT_TIMESTAMP de SQLite est en UTC
    'Inscrit le' => date('d/m/Y', strtotime($utilisateur['date_creation'])),
];
?>

<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-start gap-3 mb-4">
        <a href="/user" class="btn btn-secondary">
            Retour
        </a>
        <h1 class="">Profil utilisateur</h1>
    </div>

    <div class="card col">
        <div class="card-header">
            <h2 class="h5 mb-0"><?= $e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></h2>
        </div>

        <div class="card-body">
            <dl class="row mb-0">
                <?php foreach ($champs as $libelle => $valeur) { ?>
                    <dt class="col-sm-4"><?= $e($libelle) ?></dt>
                    <dd class="col-sm-8">
                        <?php if ($e($libelle) == 'Statut') { ?>
                        <?php $statut = $e($valeur) ? 'Supprimer' : 'Actif' ?>
                            <span class="badge <?= $statut === 'Supprimer' ? 'text-bg-danger' : 'text-bg-success' ?>"><?= $statut ?></span>
                        <?php } else { ?>
                            <?= $e($valeur) ?>
                        <?php } ?>
                    </dd>
                <?php } ?>
            </dl>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>