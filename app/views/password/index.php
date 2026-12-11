<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<h1 class="mb-3">Réinitialiser le mot de passe</h1>
<form action="/password/form" method="post" class="form-large">
    <div class="mb-3">
        <label for="nom" class="form-label">Email</label>
        <input type="email" class="form-control" id="nom" name="nom" required>
    </div>

    <button type="submit" class="btn btn-primary">Demander une réinitialisation</button>
    <a href="/connexion" class="btn btn-outline-secondary">Annuler</a>
</form>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>