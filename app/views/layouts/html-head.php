<?php require_once __DIR__ . '/icones.php'; ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($titre ?? 'Bibliothèque', ENT_QUOTES, 'UTF-8') ?> · Bibliothèque</title>

    <link rel="stylesheet" href="/assets/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/bootstrap/css/app.css">
</head>

<body>

    <div class="app-shell">

        <?php require __DIR__ . '/nav.php'; ?>

        <div class="app-content">

            <!-- Barre du haut : mobile uniquement -->
            <header class="app-topbar d-lg-none">
                <button class="btn btn-menu" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-label="Ouvrir le menu">
                    <?= icone('menu') ?>
                </button>
                <a href="/home" class="app-marque">
                    <span class="app-marque-logo"><?= icone('livre') ?></span>
                    Bibliothèque
                </a>
            </header>

            <main class="app-main">

                <!-- Notifications : $messageFlash (succès, vert) / $messageErreur (erreur, rouge) -->
                <div class="notifications">
                    <?php if (!empty($messageFlash)) { ?>
                        <div class="alert alert-success alert-dismissible fade show notification" role="status">
                            <strong>Succès :</strong>
                            <?= htmlspecialchars($messageFlash, ENT_QUOTES, 'UTF-8') ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    <?php } ?>

                    <?php if (!empty($messageErreur)) { ?>
                        <div class="alert alert-danger alert-dismissible fade show notification" role="alert">
                            <strong>Erreur :</strong>
                            <?= htmlspecialchars($messageErreur, ENT_QUOTES, 'UTF-8') ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    <?php } ?>
                </div>
