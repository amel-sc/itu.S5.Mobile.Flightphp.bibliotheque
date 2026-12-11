<?php
$role = 'visiteur';
if (isset($_SESSION['role_user'])) {
    $role = $_SESSION['role_user'];
}

$menuGestion = [
    ['Accueil', '/home', 'accueil'],
    ['Tableau de bord', '/gestion/tableau-de-bord', 'graphique'],
    ['Catalogue', '/livres', 'livre'],
    ['Prêts', '/prets', 'pret'],
    ['Nouveau prêt', '/prets/nouveau', 'ajouter'],
    ['Corbeille', '/corbeille', 'corbeille'],
    ['Profil', '/profil', 'utilisateurs']
];

$menuAdmin = $menuGestion;
$menuAdmin[] = ['User', '/user', 'utilisateur'];
$menuAdmin[] = ['Journal', '/admin/journal', 'journal'];

$menus = [
    'visiteur' => [
        ['Catalogue', '/livres', 'livre'],
        ['Connexion', '/connexion', 'connexion'],
        ['Inscription', '/inscription', 'inscription'],
    ],
    'adherent' => [
        ['Accueil', '/home', 'accueil'],
        ['Catalogue', '/livres', 'livre'],
        ['Mes prêts', '/prets', 'pret'],
        ['Profil', '/profil', 'utilisateurs']
    ],
    'bibliothecaire' => $menuGestion,
    'admin' => $menuAdmin,
];

$libellesRoles = [
    'admin' => 'Administrateur',
    'bibliothecaire' => 'Bibliothécaire',
    'adherent' => 'Adhérent',
    'visiteur' => 'Visiteur',
];

$liens = $menus[$role] ?? $menus['adherent'];

// Lien actif : celui dont l'URL est le plus long préfixe du chemin courant
// (/prets/12 -> "Prêts", /prets/nouveau -> "Nouveau prêt")
$lienActif = '';
foreach ($liens as $lien) {
    $url = $lien[1];
    if (
        ($cheminActuel === $url || strpos($cheminActuel, $url . '/') === 0)
        && strlen($url) > strlen($lienActif)
    ) {
        $lienActif = $url;
    }
}
?>

<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="menuPrincipal"
    aria-label="Menu principal">

    <div class="offcanvas-body">

        <div class="d-flex align-items-center justify-content-between">
            <a href="<?= $utilisateurConnecte ? '/home' : '/livres' ?>" class="app-marque">
                <span class="app-marque-logo"><?= icone('livre') ?></span>
                Bibliothèque
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas"
                data-bs-target="#menuPrincipal" aria-label="Fermer le menu"></button>
        </div>

        <p class="app-menu-titre">Navigation</p>

        <ul class="app-menu">
            <?php foreach ($liens as $lien) { ?>
                <li>
                    <a href="<?= htmlspecialchars($lien[1], ENT_QUOTES, 'UTF-8') ?>"
                        class="<?= $lien[1] === $lienActif ? 'active' : '' ?>"
                        <?= $lien[1] === $lienActif ? 'aria-current="page"' : '' ?>>
                        <?= icone($lien[2]) ?>
                        <?= htmlspecialchars($lien[0], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>
            <?php } ?>
        </ul>

        <?php if ($utilisateurConnecte !== null) { ?>
            <?php
            $prenom = (string) $utilisateurConnecte['prenom'];
            $nom = (string) $utilisateurConnecte['nom'];
            $initiales = mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
            ?>
            <div class="app-utilisateur">
                <span class="app-avatar"><?= htmlspecialchars($initiales, ENT_QUOTES, 'UTF-8') ?></span>
                <div class="text-truncate">
                    <div class="app-utilisateur-nom text-truncate">
                        <?= htmlspecialchars($prenom . ' ' . $nom, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div class="app-utilisateur-role">
                        <?= htmlspecialchars($libellesRoles[$role] ?? $role, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
                <form method="POST" action="/deconnexion">
                    <button type="submit" class="btn-deconnexion" title="Se déconnecter" aria-label="Se déconnecter">
                        <?= icone('deconnexion') ?>
                    </button>
                </form>
            </div>
        <?php } ?>

    </div>

</aside>
