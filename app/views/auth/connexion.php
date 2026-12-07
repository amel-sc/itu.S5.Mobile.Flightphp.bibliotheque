<?php require __DIR__ . '/../layouts/html-head.php' ?>
<?php require __DIR__ . '/../layouts/header.php' ?>

<div class="container">
    <h1>Connexion</h1>
    <form action="#" method="post">
        <div class="form-field mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com">
        </div>
        <div class="form-field mb-3">
            <label for="mdp" class="form-label">Mot de passe</label>
            <input type="password" class="form-control" id="email" name="mdp">
        </div>
        <div class="d-grid gap-2">
            <button class="btn-solid theme-primary" type="submit">Se connecter</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>