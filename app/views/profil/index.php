<?php require __DIR__ . '/../layouts/html-head.php' ?>

<?php
$e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8'); 

$champs = [
    'Nom' => $utilisateur['nom'],
    'Prénom' => $utilisateur['prenom'],
    'Email' => $utilisateur['email'],
    'Rôle' => $utilisateur['role'],
    'Langue' => $utilisateur['langue'],
    // CURRENT_TIMESTAMP de SQLite est en UTC
    'Inscrit le' => date('d/m/Y', strtotime($utilisateur['date_creation'])),
    'Email vérifier le' => $utilisateur['email_verified_at'] ? date('d/m/Y h:i:s', strtotime($utilisateur['email_verified_at'])) : null,
];
?>

<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between">
        <h1 class="mb-4">Profil utilisateur</h1>
        <div class="d-flex align-items-center gap-2">
            <a href="/profil/form" type="button" class="btn btn-primary">
                Modifier profil
            </a>
            <a href="/profil/form/mdp" type="button" class="btn btn-primary">
                Modifier mot de passe
            </a>
        </div>
    </div>

    <div class="card col">
        <div class="card-header">
            <h2 class="h5 mb-0"><?= $e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></h2>
        </div>

        <div class="card-body">
            <dl class="row mb-0">
                <?php foreach ($champs as $libelle => $valeur) { ?>
                    <dt class="col-sm-4"><?= $e($libelle) ?></dt>
                    <?php if ($valeur == null) { ?>
                        <dd class="col-sm-8">
                            <a href="#" type="button" class="btn btn-primary">
                                Vérifier l'email
                            </a>
                        </dd>
                    <?php } else { ?>
                        <dd class="col-sm-8"><?= $e($valeur) ?></dd>
                    <?php } ?>
                <?php } ?>
            </dl>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>