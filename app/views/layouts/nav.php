<?php
$role = 'visiteur';
if (isset($_SESSION['role_user'])) {
    $role = $_SESSION['role_user'];
}

$pageActuelle = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$menus = [
    'visiteur' => [
        'Accueil' => '/home',
        'Catalogue' => '/catalogue',
        'Connexion' => '/connexion'
    ],

    'adherent' => [
        'Accueil' => '/home',
        'Catalogue' => '/catalogue',
        'Adhérents' => '/adherents',
        'Prêts' => '/prets',
        'Profil' => '/profil'
    ],

    'bibliothecaire' => [
        'Accueil' => '/home',
        'Catalogue' => '/catalogue',
        'Adhérents' => '/adherents',
        'Prêts' => '/prets',
        'Tableau de bord' => '/dashboard',
        'Profil' => '/profil'
    ],

    'admin' => [
        'Accueil' => '/home',
        'Catalogue' => '/catalogue',
        'Adhérents' => '/adherents',
        'Prêts' => '/prets',
        'Tableau de bord' => '/dashboard',
        'Comptes' => '/comptes',
        'Profil' => '/profil'
    ]
];

$liens = $menus[$role] ?? $menus['visiteur'];
?>

<div class="d-flex">

    <aside class="sidebar bg-dark text-white p-3">

        <h4 class="text-center mb-4">Bibliothèque</h4>

        <ul class="nav nav-pills flex-column gap-2">

            <?php foreach ($liens as $nom => $url) { ?>
                <li class="nav-item">
                    <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                        class="nav-link text-white <?= $pageActuelle === $url ? 'active' : '' ?>">
                        <?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>
            <?php } ?>

        </ul>

    </aside>