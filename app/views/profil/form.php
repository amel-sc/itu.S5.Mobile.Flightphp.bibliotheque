<?php require __DIR__ . '/../layouts/html-head.php' ?>

<?php $e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8'); ?>

<div class="container-fluid">
    <h1 class="mb-4">Modifier mon profil</h1>

    <?php if (!empty($erreur)) { ?>
        <div class="alert alert-danger" role="alert"><?= $e($erreur) ?></div>
    <?php } ?>

    <form action="/profil/modifier" method="post" class="col-12 col-lg-8 col-xl-6">
        <div class="mb-3">
            <label for="nom" class="form-label">Nom</label>
            <input type="text" class="form-control" id="nom" name="nom"
                value="<?= $e($utilisateur['nom']) ?>" required>
        </div>

        <div class="mb-3">
            <label for="prenom" class="form-label">Prénom</label>
            <input type="text" class="form-control" id="prenom" name="prenom"
                value="<?= $e($utilisateur['prenom']) ?>" required>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email"
                value="<?= $e($utilisateur['email']) ?>" required>
        </div>

        <div class="mb-3">
            <label for="id_langue" class="form-label">Langue</label>
            <select class="form-control" id="id_langue" name="id_langue" required>
                <?php foreach ($langues as $langue) { ?>
                    <option value="<?= $e($langue['id']) ?>"
                        <?= (int) $langue['id'] === (int) $utilisateur['id_langue'] ? 'selected' : '' ?>>
                        <?= $e($langue['nom']) ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a href="/profil" class="btn btn-outline-secondary">Annuler</a>
    </form>
</div>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>