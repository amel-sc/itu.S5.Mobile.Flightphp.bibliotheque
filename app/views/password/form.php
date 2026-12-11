<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<?php $e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8'); ?>

<div class="container-fluid">
    <h1 class="mb-4">Modifier le mot de passe</h1>

    <?php if (!empty($erreur)) { ?>
        <div class="alert alert-danger" role="alert">
            <?= $e($erreur) ?>
        </div>
    <?php } ?>

    <?php if (!empty($succes)) { ?>
        <div class="alert alert-success" role="alert">
            <?= $e($succes) ?>
        </div>
    <?php } ?>

    <form action="/password/form" method="post" class="form-large">

        <input
            type="hidden"
            name="token"
            value="<?= $e($token) ?>"
        >

        <div class="mb-4">
            <label for="new-pwd-input" class="form-label">
                Nouveau mot de passe
            </label>

            <div class="input-group">
                <input
                    type="password"
                    class="form-control"
                    id="new-pwd-input"
                    name="password"
                    autocomplete="new-password"
                    required
                >

                <button
                    class="btn btn-outline-secondary toggle-pwd"
                    type="button"
                    data-cible="new-pwd-input"
                >
                    Afficher
                </button>
            </div>
        </div>

        <div class="mb-4">
            <label for="confirm-pwd-input" class="form-label">
                Confirmer le mot de passe
            </label>

            <div class="input-group">
                <input
                    type="password"
                    class="form-control"
                    id="confirm-pwd-input"
                    name="password_confirm"
                    autocomplete="new-password"
                    required
                >

                <button
                    class="btn btn-outline-secondary toggle-pwd"
                    type="button"
                    data-cible="confirm-pwd-input"
                >
                    Afficher
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">
            Réinitialiser le mot de passe
        </button>

        <a href="/connexion" class="btn btn-outline-secondary">
            Annuler
        </a>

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

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>