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

    <div class="auth-page">

        <section class="auth-visuel">
            <a href="/livres" class="app-marque">
                <span class="app-marque-logo"><?= icone('livre') ?></span>
                Bibliothèque
            </a>

            <figure>
                <blockquote>« Une bibliothèque, c'est le carrefour de tous les rêves de l'humanité. »</blockquote>
                <figcaption>— Julien Green</figcaption>
            </figure>

            <a href="/livres" class="link-light link-opacity-75">Parcourir le catalogue sans compte →</a>
        </section>

        <section class="auth-formulaire">
            <div class="auth-carte">
