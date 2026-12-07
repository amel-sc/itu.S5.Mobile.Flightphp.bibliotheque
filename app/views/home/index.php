<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<section class="text-center py-5">

    <h1 class="display-4 fw-bold">
        Bienvenue dans notre bibliothèque
    </h1>

    <p class="lead mt-3">
        Découvrez notre collection de livres et trouvez votre prochaine lecture.
    </p>

    <a href="/catalogue" class="btn btn-primary btn-lg mt-3">
        Découvrir le catalogue
    </a>

</section>

<section class="card shadow-sm p-4 mb-4">

    <h2 class="h4 mb-3">Recherche rapide</h2>

    <form action="/catalogue" method="GET">

        <div class="input-group">

            <input type="search" name="recherche" class="form-control" placeholder="Rechercher un livre, un auteur..."
                aria-label="Rechercher dans le catalogue">

            <button class="btn btn-primary" type="submit">
                Rechercher
            </button>

        </div>

    </form>

</section>

<section class="row g-4 mb-4">

    <div class="col-md-4">
        <div class="card h-100 shadow-sm p-3">
            <h3 class="h5">Catalogue</h3>
            <p>Explorez les livres disponibles dans notre bibliothèque.</p>
            <a href="/catalogue" class="btn btn-outline-primary mt-auto">
                Voir le catalogue
            </a>
        </div>
    </div>

    <?php if ($role === 'adherent') { ?>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm p-3">
                <h3 class="h5">Mes prêts</h3>
                <p>Consultez vos emprunts et leurs dates de retour.</p>
                <a href="/prets" class="btn btn-outline-primary mt-auto">
                    Mes prêts
                </a>
            </div>
        </div>
    <?php } ?>

    <?php if ($role === 'bibliothecaire' || $role === 'admin') { ?>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm p-3">
                <h3 class="h5">Gestion des prêts</h3>
                <p>Accédez à la gestion des emprunts de la bibliothèque.</p>
                <a href="/prets" class="btn btn-outline-primary mt-auto">
                    Gérer les prêts
                </a>
            </div>
        </div>
    <?php } ?>

    <?php if ($role === 'admin') { ?>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm p-3">
                <h3 class="h5">Comptes</h3>
                <p>Accédez à la gestion des comptes.</p>
                <a href="/comptes" class="btn btn-outline-primary mt-auto">
                    Gérer les comptes
                </a>
            </div>
        </div>
    <?php } ?>

</section>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>