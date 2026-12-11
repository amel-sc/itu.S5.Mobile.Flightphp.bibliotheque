<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<h1 class="mb-3">Réinitialiser le mot de passe</h1>

<?php if (!empty($erreur)) { ?>
    <div class="alert alert-danger" role="alert"><?= $erreur ?></div>
<?php } ?>

<?php if (!empty($succes)) { ?>
    <div class="alert alert-success" role="alert"><?= $succes ?></div>
<?php } ?>

<form action="/password/form" method="post" class="form-large">
    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password" required>
    </div>

    <div class="mb-3">
        <label for="password_confirm" class="form-label">Email</label>
        <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
    </div>

    <button type="submit" class="btn btn-primary">Réinitialiser le mot de passe</button>
    <a href="/connexion" class="btn btn-outline-secondary">Annuler</a>
</form>
<?php require __DIR__ . '/../layouts/html-foot.php'; ?>