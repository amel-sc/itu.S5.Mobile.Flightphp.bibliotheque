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
