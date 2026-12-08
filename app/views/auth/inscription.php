<?php require __DIR__ . '/../layouts/auth-head.php'; ?>

<h1 class="mb-1">Créer un compte</h1>
<p class="text-secondary mb-4">Inscrivez-vous comme adhérent pour emprunter des livres.</p>

<?php if (!empty($erreur)) { ?>
    <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php } ?>

<form action="/inscription" method="post" class="form-inline">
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

    <div class="d-grid mb-3">
        <button class="btn btn-primary btn-icone justify-content-center" type="submit">
            <?= icone('inscription') ?> S'inscrire
        </button>
    </div>

    <p class="text-center text-secondary mb-0">
        Déjà inscrit ? <a href="/connexion">Se connecter</a>
    </p>
</form>

<?php require __DIR__ . '/../layouts/auth-foot.php'; ?>
