<?php
use App\Utils\DateUtils; 
require __DIR__ . '/../layouts/html-head.php' 
?>

<?php
$e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8'); 

$champs = [
    'Nom' => $utilisateur['nom'],
    'Prénom' => $utilisateur['prenom'],
    'Email' => $utilisateur['email'],
    'Rôle' => $utilisateur['role'],
    'Langue' => $utilisateur['langue'],
    // CURRENT_TIMESTAMP de SQLite est en UTC
    'Inscrit le' => DateUtils::afficher($utilisateur['date_creation']),

    'Email vérifié le' => DateUtils::afficher($utilisateur['email_verified_at']),
];
?>

<div class="container-fluid">
    <div class="mb-3 d-flex align-items-center justify-content-between">
        <h1>Profil utilisateur</h1>
        <div class="d-flex align-items-center gap-2">
            <a href="/profil/form" type="button" class="btn btn-primary">
                Modifier profil
            </a>
            <a href="/profil/form/mdp" type="button" class="btn btn-primary">
                Modifier mot de passe
            </a>
        </div>
    </div>


    <?php if (!empty($erreur)) { ?>
        <div class="alert alert-danger" role="alert"><?= $erreur ?></div>
    <?php } ?>

    <?php if (!empty($succes)) { ?>
        <div class="alert alert-success" role="alert"><?= $succes ?></div>
    <?php } ?>

    <?php if (!empty($profilError)) { ?>
        <div class="alert alert-danger" role="alert"><?= $profilError ?></div>
    <?php } ?>

    <?php if (!empty($profilSuccess)) { ?>
        <div class="alert alert-success" role="alert"><?= $profilSuccess ?></div>
    <?php } ?>

    <div class="card col mb-3">
        <div class="card-header">
            <h2 class="h5 mb-0"><?= $e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></h2>
        </div>

        <div class="card-body">
            <dl class="row mb-0">
                <?php foreach ($champs as $libelle => $valeur) { ?>
                    <dt class="col-sm-4"><?= $e($libelle) ?></dt>
                    <?php if ($valeur == null) { ?>
                        <dd class="col-sm-8">
                            <span class="text-danger fw-bold">Votre Email n'est pas encore vérifier</span>
                        </dd>
                    <?php } else { ?>
                        <dd class="col-sm-8">
                            <?= $e($valeur) ?>
                        </dd>
                    <?php } ?>
                <?php } ?>
            </dl>
        </div>
    </div>


        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
            <form id="formConfirmation" action="/email/ask-token" method="post">
                <input type="hidden" name="email" value="<?= $utilisateur['email'] ?>">
                <button class="btn btn-primary" type="submit">Vérifier mon email</button>
            </form>
        </div>
</div>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>