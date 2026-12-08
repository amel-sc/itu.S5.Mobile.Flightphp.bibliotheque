<?php require __DIR__ . '/../layouts/html-head.php' ?>

<?php $e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8'); ?>

<div class="container-fluid">
    <h1 class="mb-4">Modifier mon profil</h1>

    <?php if (!empty($erreur)) { ?>
        <div class="alert alert-danger" role="alert"><?= $e($erreur) ?></div>
    <?php } ?>

    <?php if (!empty($succes)) { ?>
        <div class="alert alert-success" role="alert"><?= $e($succes) ?></div>
    <?php } ?>

    <form action="/profil/form" method="post" class="form-large">
        <div class="mb-3">
            <label for="nom" class="form-label">Nom</label>
            <input type="text" class="form-control" id="nom" name="nom"
                value="<?= $e($old['nom'] ?? $utilisateur['nom']) ?>" required>
        </div>

        <div class="mb-3">
            <label for="prenom" class="form-label">Prénom</label>
            <input type="text" class="form-control" id="prenom" name="prenom"
                value="<?= $e($old['prenom'] ?? $utilisateur['prenom']) ?>" required>
        </div>

        <div class="mb-3">
            <label for="id_langue" class="form-label">Langue</label>

            <?php $langueChoisie = (int) ($old['id_langue'] ?? $utilisateur['id_langue']); ?>

            <select class="form-control" id="id_langue" name="id_langue" required>
                <?php foreach ($langues as $langue) { ?>
                    <option value="<?= $e($langue['id']) ?>"
                        <?= (int) $langue['id'] === $langueChoisie ? 'selected' : '' ?>>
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