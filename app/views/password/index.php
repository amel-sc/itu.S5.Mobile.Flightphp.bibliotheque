<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<h1 class="mb-3">Réinitialiser le mot de passe</h1>

<?php if (!empty($erreur)) { ?>
    <div class="alert alert-danger" role="alert"><?= $erreur ?></div>
<?php } ?>

<?php if (!empty($succes)) { ?>
    <div class="alert alert-success" role="alert"><?= $succes ?></div>
<?php } ?>

<?php if (empty($link)) { ?>
    <form action="/password" method="post" class="form-large">
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>

        <button type="submit" class="btn btn-primary">Demander une réinitialisation</button>
        <a href="/connexion" class="btn btn-outline-secondary">Annuler</a>
    </form>
<?php } else { ?>
    <div class="alert alert-success text-break">
        <p>Votre lien de réinitialisation :</p>

        <a href="<?= htmlspecialchars($link) ?>">
            <?= htmlspecialchars($link) ?>
        </a>
    </div>
<?php } ?>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>