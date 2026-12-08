<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Nouveau prêt</h1>
        <a href="/prets" class="btn btn-secondary">Retour</a>
    </div>

    <form method="POST" action="/prets/nouveau" id="formulaire_pret">

        <!-- Sélection de l'adhérent -->
        <div class="mb-3">
            <label for="id_utilisateur" class="form-label">Adhérent</label>

            <input
                type="text"
                id="recherche_adherent"
                class="form-control"
                list="liste_adherents"
                placeholder="Tapez le nom, le prénom ou l’email..."
                autocomplete="off"
                required
            >

            <datalist id="liste_adherents">
                <?php foreach ($adherents as $adherent) { ?>
                    <option value="<?= htmlspecialchars(
                        $adherent['prenom'] . ' ' . $adherent['nom'] . ' (' . $adherent['email'] . ')',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"></option>
                <?php } ?>
            </datalist>

            <input type="hidden" name="id_utilisateur" id="id_utilisateur">
        </div>

        <!-- Recherche du livre -->
        <div class="mb-3">
            <label for="recherche_livre" class="form-label">Rechercher un livre</label>

            <input
                type="text"
                id="recherche_livre"
                class="form-control"
                list="liste_livres"
                placeholder="Tapez le titre, l'auteur ou l'ISBN..."
                autocomplete="off"
                required
            >

            <datalist id="liste_livres">
                <?php foreach ($livres as $livre) { ?>
                    <option value="<?= htmlspecialchars(
                        $livre['titre'] . ' — ' . $livre['prenom_auteur'] . ' ' . $livre['nom_auteur'] . ' — ' . $livre['isbn'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"></option>
                <?php } ?>
            </datalist>

            <input type="hidden" name="id_livre" id="id_livre">

            <small class="text-muted">
                Sélectionnez un livre parmi les suggestions.
            </small>
        </div>

        <button type="submit" class="btn btn-primary">
            Enregistrer le prêt
        </button>

        <a href="/prets" class="btn btn-secondary">
            Annuler
        </a>

    </form>

</div>

<script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    const livres = <?= json_encode(
        $livres,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const rechercheLivre = document.getElementById('recherche_livre');
    const idLivre = document.getElementById('id_livre');
    const rechercheAdherent = document.getElementById('recherche_adherent');
    const idAdherent = document.getElementById('id_utilisateur');
    const formulaire = document.getElementById('formulaire_pret');
    const idLivreSelectionne = <?= json_encode((int) ($idLivreSelectionne ?? 0)) ?>;
    const adherents = <?= json_encode(
        $adherents,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    function retrouverLivre() {
        const valeur = rechercheLivre.value.trim();

        const livre = livres.find(function (livre) {
            const libelle = livre.titre
                + ' — '
                + livre.prenom_auteur
                + ' '
                + livre.nom_auteur
                + ' — '
                + livre.isbn;

            return libelle === valeur;
        });

        if (livre) {
            idLivre.value = livre.id;
        } else {
            idLivre.value = '';
        }
    }

    function retrouverAdherent() {
        const valeur = rechercheAdherent.value.trim();
        const adherent = adherents.find(function (adherent) {
            const libelle = adherent.prenom
                + ' '
                + adherent.nom
                + ' ('
                + adherent.email
                + ')';

            return libelle === valeur;
        });

        idAdherent.value = adherent ? adherent.id : '';
    }

    if (idLivreSelectionne > 0) {
        const livreSelectionne = livres.find(function (livre) {
            return Number(livre.id) === idLivreSelectionne;
        });

        if (livreSelectionne) {
            rechercheLivre.value = livreSelectionne.titre
                + ' — '
                + livreSelectionne.prenom_auteur
                + ' '
                + livreSelectionne.nom_auteur
                + ' — '
                + livreSelectionne.isbn;
            idLivre.value = livreSelectionne.id;
        }
    }

    rechercheLivre.addEventListener('input', retrouverLivre);
    rechercheLivre.addEventListener('change', retrouverLivre);
    rechercheAdherent.addEventListener('input', retrouverAdherent);
    rechercheAdherent.addEventListener('change', retrouverAdherent);

    formulaire.addEventListener('submit', function (event) {
        retrouverLivre();
        retrouverAdherent();

        if (idLivre.value === '' || idAdherent.value === '') {
            event.preventDefault();
            alert('Veuillez sélectionner un adhérent et un livre dans les suggestions.');
        }
    });
</script>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>
