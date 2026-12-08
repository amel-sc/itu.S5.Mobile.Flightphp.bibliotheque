<?php require __DIR__ . '/layouts/html-head.php'; ?>

<?php
/**
 * @var list<array{libelle: string, valeur: int, lien: string, couleur: string, aide: string}> $cartes
 * @var list<array{mois: string, libelle: string, total: int}> $pretsParMois
 * @var string $dateDonnees
 */
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1>Tableau de bord</h1>
        <p class="page-soustitre mb-0">Activité de la bibliothèque en un coup d'œil.</p>
    </div>

    <span class="date-donnees">
        <?= icone('horloge') ?>
        Données au <?= htmlspecialchars($dateDonnees, ENT_QUOTES, 'UTF-8') ?>
    </span>
</div>

<!-- Indicateurs : chaque carte ouvre la liste filtrée correspondante -->
<section class="row g-3 mb-4" aria-label="Indicateurs">
    <?php foreach ($cartes as $carte) { ?>
        <div class="col-sm-6 col-xl-3">
            <a href="<?= htmlspecialchars($carte['lien'], ENT_QUOTES, 'UTF-8') ?>"
                class="card indicateur indicateur-<?= htmlspecialchars($carte['couleur'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="indicateur-libelle"><?= htmlspecialchars($carte['libelle'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="indicateur-valeur"><?= (int) $carte['valeur'] ?></div>
                <div class="indicateur-aide"><?= htmlspecialchars($carte['aide'], ENT_QUOTES, 'UTF-8') ?></div>
                <span class="indicateur-lien">Voir la liste →</span>
            </a>
        </div>
    <?php } ?>
</section>

<!-- Prêts par mois -->
<section class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Prêts par mois</span>
        <span class="text-secondary small fw-normal">12 derniers mois</span>
    </div>

    <div class="card-body">
        <div class="graphique">
            <canvas id="graphique-prets" role="img"
                aria-label="Graphique en barres du nombre de prêts par mois sur les 12 derniers mois"></canvas>
        </div>

        <!-- Les mêmes données en tableau, pour les lecteurs d'écran et sans JavaScript -->
        <table class="visually-hidden">
            <caption>Nombre de prêts par mois</caption>
            <thead>
                <tr><th scope="col">Mois</th><th scope="col">Prêts</th></tr>
            </thead>
            <tbody>
                <?php foreach ($pretsParMois as $ligne) { ?>
                    <tr>
                        <td><?= htmlspecialchars($ligne['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $ligne['total'] ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Données du graphique : bloc JSON non exécuté, lu par tableau-de-bord.js -->
<script type="application/json" id="donnees-prets-par-mois"><?= json_encode(
    $pretsParMois,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
) ?></script>

<script nonce="<?= htmlspecialchars($nonce ?? '', ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/chart.umd.min.js"></script>
<script nonce="<?= htmlspecialchars($nonce ?? '', ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/tableau-de-bord.js"></script>

<?php require __DIR__ . '/layouts/html-foot.php'; ?>
