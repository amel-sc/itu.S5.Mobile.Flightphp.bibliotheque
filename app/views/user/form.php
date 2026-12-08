<?php require __DIR__ . '/../layouts/html-head.php' ?>

<?php $e = fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8'); ?>

<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-start gap-3 mb-4">
        <a href="/user" class="btn btn-secondary">
            Retour
        </a>
        <h1>Créer un utilisateur</h1>
    </div>

    <?php if (!empty($erreur)) { ?>
        <div class="alert alert-danger" role="alert"><?= $e($erreur) ?></div>
    <?php } ?>

    <?php if (!empty($succes)) { ?>
        <div class="alert alert-success" role="alert"><?= $e($succes) ?></div>
    <?php } ?>

    <form action="/user/form" method="post" class="form-large">
        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label for="prenom" class="form-label">Prénom</label>
                <input type="text" class="form-control" id="prenom" name="prenom" autocomplete="given-name"
                    value="<?= htmlspecialchars((string) ($old['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Jeanne" required>
            </div>
            <div class="col-sm-6">
                <label for="nom" class="form-label">Nom</label>
                <input type="text" class="form-control" id="nom" name="nom" autocomplete="family-name"
                    value="<?= htmlspecialchars((string) ($old['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Rakoto" required>
            </div>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" autocomplete="email"
                value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                placeholder="nom@exemple.com" required>
        </div>

        <div class="mb-3">
            <label for="role" class="form-label">Role</label>
            <select class="form-select" name="role" id="role" required>
                <?php foreach ($roles as $role) { ?>
                    <option value="<?= (int) $role['id'] ?>"
                        <?= (string) ($old['role'] ?? '') === (string) $role['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string) $role['nom'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="langue" class="form-label">Langue</label>
            <select class="form-select" name="langue" id="langue" required>
                <?php foreach ($langues as $langue) { ?>
                    <option value="<?= (int) $langue['id'] ?>"
                        <?= (string) ($old['langue'] ?? '') === (string) $langue['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string) $langue['nom'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="mb-4">
            <label for="pwd-input" class="form-label">Mot de passe</label>
            <div class="input-group">
                <input type="password" class="form-control" id="pwd-input" name="mdp" minlength="8"
                    autocomplete="new-password" required>
                <button id="pwd-btn" class="btn btn-outline-secondary" type="button">Afficher</button>
            </div>
            <div class="form-text">8 caractères minimum.</div>
        </div>

        <button type="submit" class="btn btn-primary">Créer l'utilisateur</button>
        <a href="/user" class="btn btn-outline-secondary">Annuler</a>
    </form>
</div>

<script nonce="<?= htmlspecialchars($nonce ?? '', ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/password.js"></script>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>