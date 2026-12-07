<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<?php
$paramsTri = [
    'q' => $recherche,
    'genre' => $idGenre,
    'disponible' => $disponible ? 1 : 0
];

function lienTri(string $colonne, string $libelle, string $tri, string $ordre, array $params): string
{
    $nouvelOrdre = 'ASC';

    if ($tri === $colonne && $ordre === 'ASC') {
        $nouvelOrdre = 'DESC';
    }

    $params['tri'] = $colonne;
    $params['ordre'] = $nouvelOrdre;

    return '<a class="text-white text-decoration-none" href="/livres?' .
        htmlspecialchars(http_build_query($params), ENT_QUOTES, 'UTF-8') .
        '">' . htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') . '</a>';
}
?>

<div class="container-fluid">

    <!-- En-tête -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Catalogue des livres</h1>

        <?php if (in_array($role, ['admin', 'bibliothecaire'], true)) { ?>
            <a href="/gestion/livres/nouveau" class="btn btn-success">
                Ajouter un livre
            </a>
        <?php } ?>
    </div>

    <!-- Recherche et filtres -->
    <form method="GET" action="/livres" class="row g-3 mb-4">

        <div class="col-md-4">
            <input type="text" name="q" class="form-control" placeholder="Titre, auteur ou ISBN..."
                value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="col-md-3">
            <select name="genre" class="form-select">
                <option value="0">Tous les genres</option>

                <?php foreach ($genres as $genre) { ?>
                    <option value="<?= $genre['id'] ?>" <?= $idGenre === (int) $genre['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($genre['nom'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="col-md-3">
            <select name="disponible" class="form-select">
                <option value="0">Tous les livres</option>
                <option value="1" <?= $disponible ? 'selected' : '' ?>>
                    Disponibles uniquement
                </option>
            </select>
        </div>

        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
                Rechercher
            </button>
        </div>

    </form>

    <!-- Nombre de résultats -->
    <p>
        <strong><?= $pagination->getTotalItems() ?></strong>
        résultat(s) trouvé(s).
    </p>

    <?php if (count($livres) > 0) { ?>

        <!-- Tableau des livres -->
        <div class="table-responsive">

            <table class="table table-striped table-hover align-middle">

                <thead class="table-dark">
                    <tr>
                        <th><?= lienTri('titre', 'Titre', $tri, $ordre, $paramsTri) ?></th>
                        <th><?= lienTri('auteur', 'Auteur', $tri, $ordre, $paramsTri) ?></th>
                        <th><?= lienTri('genre', 'Genre', $tri, $ordre, $paramsTri) ?></th>
                        <th><?= lienTri('annee', 'Année', $tri, $ordre, $paramsTri) ?></th>
                        <th>Disponibilité</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($livres as $livre) { ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $livre['prenom_auteur'] . ' ' . $livre['nom_auteur'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($livre['nom_genre'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars((string) $livre['annee'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <span class="badge <?= $livre['exemplaires_disponibles'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $livre['exemplaires_disponibles'] ?>
                                    / <?= $livre['nombre_exemplaires'] ?>
                                </span>
                            </td>

                            <td>
                                <a href="/livres/<?= $livre['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    Détails
                                </a>
                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

        <!-- Pagination -->
        <?php if ($pagination->getTotalPages() > 1) { ?>

            <nav aria-label="Pagination des livres">

                <ul class="pagination justify-content-center">

                    <li class="page-item <?= $pagination->getCurrentPage() <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link"
                            href="<?= htmlspecialchars($pagination->url($pagination->getCurrentPage() - 1), ENT_QUOTES, 'UTF-8') ?>">
                            Précédent
                        </a>
                    </li>

                    <?php for ($i = 1; $i <= $pagination->getTotalPages(); $i++) { ?>

                        <li class="page-item <?= $i === $pagination->getCurrentPage() ? 'active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars($pagination->url($i), ENT_QUOTES, 'UTF-8') ?>">
                                <?= $i ?>
                            </a>
                        </li>

                    <?php } ?>

                    <li
                        class="page-item <?= $pagination->getCurrentPage() >= $pagination->getTotalPages() ? 'disabled' : '' ?>">
                        <a class="page-link"
                            href="<?= htmlspecialchars($pagination->url($pagination->getCurrentPage() + 1), ENT_QUOTES, 'UTF-8') ?>">
                            Suivant
                        </a>
                    </li>

                </ul>

            </nav>

        <?php } ?>

    <?php } else { ?>

        <div class="alert alert-info">
            Aucun livre ne correspond à votre recherche.
        </div>

    <?php } ?>

</div>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>