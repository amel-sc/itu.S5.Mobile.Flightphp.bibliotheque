<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<div class="container-fluid">

    <h1 class="mb-4">
        <?= $mode === 'modifier' ? 'Modifier un livre' : 'Ajouter un livre' ?>
    </h1>

    <form method="POST" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>">
        <form method="POST" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>">

            <input type="hidden" name="jeton" value="<?= htmlspecialchars((string) $jeton, ENT_QUOTES, 'UTF-8') ?>">

            <div class="mb-3">
                <label class="form-label">ISBN</label>
                <input type="text" name="isbn" class="form-control"
                    value="<?= htmlspecialchars($donnees['isbn'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (isset($erreurs['isbn'])) { ?>
                    <div class="text-danger"><?= htmlspecialchars(implode(' ', $erreurs['isbn']), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label class="form-label">Titre</label>
                <input type="text" name="titre" class="form-control"
                    value="<?= htmlspecialchars($donnees['titre'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (isset($erreurs['titre'])) { ?>
                    <div class="text-danger"><?= htmlspecialchars(implode(' ', $erreurs['titre']), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label class="form-label">Année de publication</label>
                <input type="number" name="annee" class="form-control"
                    value="<?= htmlspecialchars((string) ($donnees['annee'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <?php if (isset($erreurs['annee'])) { ?>
                    <div class="text-danger"><?= htmlspecialchars(implode(' ', $erreurs['annee']), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label class="form-label">Résumé</label>
                <textarea name="resume" class="form-control"
                    rows="4"><?= htmlspecialchars($donnees['resume'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Auteur</label>
                <select name="id_auteur" class="form-select">
                    <option value="">Choisir un auteur</option>
                    <?php foreach ($auteurs as $auteur) { ?>
                        <option value="<?= $auteur['id'] ?>" <?= (string) ($donnees['id_auteur'] ?? '') === (string) $auteur['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($auteur['prenom'] . ' ' . $auteur['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php } ?>
                </select>
                <?php if (isset($erreurs['id_auteur'])) { ?>
                    <div class="text-danger">
                        <?= htmlspecialchars(implode(' ', $erreurs['id_auteur']), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label class="form-label">Genre</label>
                <select name="id_genre" class="form-select">
                    <option value="">Choisir un genre</option>
                    <?php foreach ($genres as $genre) { ?>
                        <option value="<?= $genre['id'] ?>" <?= (string) ($donnees['id_genre'] ?? '') === (string) $genre['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($genre['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php } ?>
                </select>
                <?php if (isset($erreurs['id_genre'])) { ?>
                    <div class="text-danger">
                        <?= htmlspecialchars(implode(' ', $erreurs['id_genre']), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php } ?>
            </div>

            <div class="mb-3">
                <label class="form-label">Nombre d'exemplaires</label>
                <input type="number" name="nombre_exemplaires" min="1" class="form-control"
                    value="<?= htmlspecialchars((string) ($donnees['nombre_exemplaires'] ?? 1), ENT_QUOTES, 'UTF-8') ?>">
                <?php if (isset($erreurs['nombre_exemplaires'])) { ?>
                    <div class="text-danger">
                        <?= htmlspecialchars(implode(' ', $erreurs['nombre_exemplaires']), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php } ?>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="/livres" class="btn btn-secondary">Annuler</a>
            </div>

        </form>

</div>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>