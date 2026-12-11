<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<h1 class="mb-3">Réinitialiser le mot de passe</h1>

<?php if (!empty($erreur)) { ?>
    <div class="alert alert-danger" role="alert"><?= $erreur ?></div>
<?php } ?>

<?php if (!empty($succes)) { ?>
    <div class="alert alert-success" role="alert"><?= $succes ?></div>
<?php } ?>

<?php if (empty($link)) { ?>
    <div class="alert alert-danger text-break">
        <p>Aucun lien de vérification envoyé</p>
    </div>
<?php } else { ?>
    <div class="alert alert-success text-break">
        <p>Votre lien de réinitialisation :</p>

        <a href="<?= htmlspecialchars($link) ?>">
            <?= htmlspecialchars($link) ?>
        </a>
    </div>
<?php } ?>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>