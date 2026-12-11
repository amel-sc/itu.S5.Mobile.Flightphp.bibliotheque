<?php require __DIR__ . '/../layouts/auth-head.php'; ?>

<h1 class="mb-1">Connexion</h1>
<p class="text-secondary mb-4">Accédez à vos prêts et à la gestion de la bibliothèque.</p>

<?php if (!empty($erreurEmail = FlashData::getFlash('email-error'))) { ?>
    <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars($erreurEmail, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php } ?>

<?php if (!empty($succesEmail = FlashData::getFlash('email-success'))) { ?>
    <div class="alert alert-success" role="alert">
        <?= htmlspecialchars($succesEmail, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php } ?>

<?php $link = $_GET['link'] ?? '' ?>

<?php if (!empty($link)) { ?>
   <div class="alert alert-success text-break">
        <p>Votre lien dev vérification d'email :</p>

        <a href="<?= htmlspecialchars($link) ?>">
            <?= htmlspecialchars($link) ?>
        </a>
    </div>
<?php } ?>

<form action="/connexion" method="post" class="form-inline">
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email" autocomplete="email"
            value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
            placeholder="nom@exemple.com" required autofocus>
    </div>

    <div class="mb-4">
        <label for="pwd-input" class="form-label">Mot de passe</label>
        <div class="input-group">
            <input type="password" class="form-control" id="pwd-input" name="mdp"
                autocomplete="current-password" required>
            <button id="pwd-btn" class="btn btn-outline-secondary" type="button">Afficher</button>
        </div>
    </div>

    <div class="d-grid mb-3">
        <button class="btn btn-primary btn-icone justify-content-center" type="submit">
            <?= icone('connexion') ?> Se connecter
        </button>
    </div>

    <p class="text-center text-secondary mb-3">
        Pas encore de compte ? <a href="/inscription">Créer un compte</a>
    </p>
    <p class="text-center text-secondary mb-0">
        Réinitialiser le mot de passe ? <a href="/password">Réinitialiser</a>
    </p>
</form>

<?php require __DIR__ . '/../layouts/auth-foot.php'; ?>
