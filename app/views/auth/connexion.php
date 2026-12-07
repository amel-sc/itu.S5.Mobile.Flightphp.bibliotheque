<?php require __DIR__ . '/../layouts/html-head.php' ?>

<div class="container">
    
    <h1>Connexion</h1>

    <?php if (isset($erreur)) { ?>
        <div class="alert theme-danger mb-3" role="alert">
            <p><?= $erreur ?></p>
        </div>
    <?php } ?>

    <form action="/connexion" method="post">
        <div class="form-field mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= $old['email'] ?? '' ?>" placeholder="name@example.com" required>
        </div>
        <div class="form-field mb-3">
            <label for="pwd-input" class="form-label">Mot de passe</label>
            <div class="input-group">
                <input type="password" class="form-control" id="pwd-input" name="mdp" required>
                <button id="pwd-btn" class="btn-outline theme-secondary input-group-btn" type="button">Afficher</button>
            </div>
        </div>
        <div class="d-grid gap-2 mb-3">
            <button class="btn-solid theme-primary" type="submit">Se connecter</button>
        </div>
        <p class="mb-3"><a class="hover:link-70" href="#">Mot de passe oublié</a></p>
        <p class="mb-3"><a class="hover:link-70" href="/inscription">Créer un compte</a></p>
    </form>
</div>

<script nonce="<?= htmlspecialchars($nonce) ?>" src="/assets/js/password.js"></script>
<?php require __DIR__ . '/../layouts/html-foot.php' ?>