<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<div class="container text-center py-5">

    <h1 class="display-1 fw-bold text-danger">404</h1>

    <h2 class="mb-3">Page introuvable</h2>

    <p class="lead mb-4">
        Désolé, la page que vous recherchez n'existe pas
        ou a été déplacée.
    </p>

    <div class="d-flex justify-content-center gap-3">

        <a href="/" class="btn btn-primary">
            Retour à l'accueil
        </a>

        <a href="#" class="btn btn-outline-secondary" onclick="history.back(); return false;">
            Page précédente
        </a>

    </div>

</div>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>