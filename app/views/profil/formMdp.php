<?php require __DIR__ . '/../layouts/html-head.php' ?>

<?php $e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8'); ?>

<div class="container-fluid">
    <h1 class="mb-4">Modifier mon mot de passe</h1>

    <?php if (!empty($erreur)) { ?>
        <div class="alert alert-danger" role="alert"><?= $e($erreur) ?></div>
    <?php } ?>
    <?php if (!empty($succes)) { ?>
        <div class="alert alert-success" role="alert"><?= $e($succes) ?></div>
    <?php } ?>

    <form action="/profil/form/mdp" method="post" class="form-large">
        <div class="mb-4">
            <label for="old-pwd-input" class="form-label">Ancien mot de passe</label>
            <div class="input-group">
                <input type="password" class="form-control" id="old-pwd-input" name="oldMdp"
                    autocomplete="current-password" required>
                <button class="btn btn-outline-secondary toggle-pwd" type="button"
                    data-cible="old-pwd-input">Afficher</button>
            </div>
        </div>

        <div class="mb-4">
            <label for="new-pwd-input" class="form-label">Nouveau mot de passe</label>
            <div class="input-group">
                <input type="password" class="form-control" id="new-pwd-input" name="newMdp"
                    autocomplete="new-password" required>
                <button class="btn btn-outline-secondary toggle-pwd" type="button"
                    data-cible="new-pwd-input">Afficher</button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a href="/profil" class="btn btn-outline-secondary">Annuler</a>
    </form>
</div>

<script nonce="<?= $e($nonce ?? '') ?>">
document.querySelectorAll('.toggle-pwd').forEach(function (bouton) {
    bouton.addEventListener('click', function () {
        const input = document.getElementById(bouton.dataset.cible);
        const cache = input.type === 'password';

        input.type = cache ? 'text' : 'password';
        bouton.textContent = cache ? 'Cacher' : 'Afficher';
    });
});
</script>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>