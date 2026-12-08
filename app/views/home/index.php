<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<?php
$utilisateurConnecte = $utilisateurConnecte ?? null;
$role = $role ?? 'visiteur';
$prenom = $utilisateurConnecte !== null ? (string) $utilisateurConnecte['prenom'] : '';
$estGestion = in_array($role, ['bibliothecaire', 'admin'], true);

// Raccourcis selon le rôle : [titre, description, lien, icône]
$raccourcis = [
    ['Catalogue', 'Explorez les livres et leur disponibilité.', '/livres', 'livre'],
];

if ($estGestion) {
    $raccourcis[] = ['Tableau de bord', 'Prêts en cours, retards et activité du mois.', '/gestion/tableau-de-bord', 'graphique'];
    $raccourcis[] = ['Enregistrer un prêt', 'Prêter un livre disponible à un adhérent.', '/prets/nouveau', 'ajouter'];
    $raccourcis[] = ['Gérer les prêts', 'Suivre les emprunts et valider les retours.', '/prets', 'pret'];
    $raccourcis[] = ['Ajouter un livre', 'Enrichir le catalogue de la bibliothèque.', '/gestion/livres/nouveau', 'livre'];
    $raccourcis[] = ['Adhérents', 'Consulter les comptes adhérents.', '/adherent', 'utilisateurs'];
} else {
    $raccourcis[] = ['Mes prêts', 'Vos emprunts et leurs dates de retour.', '/prets', 'pret'];
}
?>

<section class="hero mb-4">
    <p class="mb-1 text-uppercase small fw-semibold">Bibliothèque</p>
    <h1 class="mb-2">Bonjour <?= htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8') ?> !</h1>
    <p class="mb-4">
        <?= $estGestion
            ? 'Retrouvez ici les raccourcis de gestion de la bibliothèque.'
            : 'Trouvez votre prochaine lecture et suivez vos emprunts.' ?>
    </p>

    <form action="/livres" method="GET" role="search">
        <div class="input-group input-group-lg">
            <input type="search" name="q" class="form-control" placeholder="Titre, auteur ou ISBN…"
                aria-label="Rechercher dans le catalogue">
            <button class="btn btn-warning btn-icone" type="submit">
                <?= icone('recherche') ?> Rechercher
            </button>
        </div>
    </form>
</section>

<h2 class="h5 fw-bold mb-3">Accès rapide</h2>

<section class="row g-3">
    <?php foreach ($raccourcis as $raccourci) { ?>
        <div class="col-sm-6 col-xl-4">
            <a href="<?= htmlspecialchars($raccourci[2], ENT_QUOTES, 'UTF-8') ?>" class="card raccourci">
                <span class="raccourci-icone"><?= icone($raccourci[3]) ?></span>
                <h2><?= htmlspecialchars($raccourci[0], ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($raccourci[1], ENT_QUOTES, 'UTF-8') ?></p>
            </a>
        </div>
    <?php } ?>
</section>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>
