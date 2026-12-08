<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<?php
$paramsTri = [
    'q' => $recherche,
    'statut' => $statut,
    'date_debut' => $dateDebut,
    'date_fin' => $dateFin
];

function lienTriPrets(string $colonne, string $libelle, string $tri, string $ordre, array $params): string
{
    $nouvelOrdre = 'ASC';

    if ($tri === $colonne && $ordre === 'ASC') {
        $nouvelOrdre = 'DESC';
    }

    $params['tri'] = $colonne;
    $params['ordre'] = $nouvelOrdre;

    return '<a class="text-white text-decoration-none" href="/prets?' .
        htmlspecialchars(http_build_query($params), ENT_QUOTES, 'UTF-8') .
        '">' . htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') . '</a>';
}
?>

<div class="container-fluid">

    <?php $estGestion = in_array($role ?? 'visiteur', ['admin', 'bibliothecaire'], true); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1><?= htmlspecialchars($titre ?? 'Liste des prêts', ENT_QUOTES, 'UTF-8') ?></h1>

        <?php if ($estGestion) { ?>
            <a href="/prets/nouveau" class="btn btn-success btn-icone">
                <?= icone('ajouter') ?> Nouveau prêt
            </a>
        <?php } ?>
    </div>

    <!-- Recherche et filtres -->
    <form method="GET" action="/prets" class="row g-3 mb-4">

        <div class="col-md-3">
            <input type="text" name="q" class="form-control" placeholder="Livre ou adhérent..."
                list="suggestions_prets" autocomplete="off"
                value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>">

            <datalist id="suggestions_prets">
                <?php foreach ($suggestions ?? [] as $suggestion) { ?>
                    <option value="<?= htmlspecialchars($suggestion, ENT_QUOTES, 'UTF-8') ?>"></option>
                <?php } ?>
            </datalist>
        </div>

        <div class="col-md-3">
            <select name="statut" class="form-select">
                <option value="">Tous les statuts</option>
                <option value="en cours" <?= $statut === 'en cours' ? 'selected' : '' ?>>En cours</option>
                <option value="en retard" <?= $statut === 'en retard' ? 'selected' : '' ?>>En retard</option>
                <option value="rendu" <?= $statut === 'rendu' ? 'selected' : '' ?>>Rendu</option>
            </select>
        </div>

        <div class="col-md-2">
            <input type="date" name="date_debut" class="form-control"
                value="<?= htmlspecialchars($dateDebut, ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="col-md-2">
            <input type="date" name="date_fin" class="form-control"
                value="<?= htmlspecialchars($dateFin, ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filtrer</button>
        </div>

    </form>

    <p>
        <strong><?= $pagination->getTotalItems() ?></strong>
        prêt(s) trouvé(s).
    </p>

    <?php if (count($prets) > 0) { ?>

        <div class="table-responsive">

            <table class="table table-striped table-hover align-middle">

                <thead class="table-dark">
                    <tr>
                        <th><?= lienTriPrets('titre_livre', 'Livre', $tri, $ordre, $paramsTri) ?></th>
                        <th><?= lienTriPrets('nom_adherent', 'Adhérent', $tri, $ordre, $paramsTri) ?></th>
                        <th><?= lienTriPrets('date_pret', 'Date du prêt', $tri, $ordre, $paramsTri) ?></th>
                        <th><?= lienTriPrets('date_retour_prevue', 'Retour prévu', $tri, $ordre, $paramsTri) ?></th>
                        <th><?= lienTriPrets('statut', 'Statut', $tri, $ordre, $paramsTri) ?></th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($prets as $pret) { ?>

                        <tr>
                            <td><?= htmlspecialchars($pret['titre_livre'], ENT_QUOTES, 'UTF-8') ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    $pret['prenom_adherent'] . ' ' . $pret['nom_adherent'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td><?= htmlspecialchars($pret['date_pret'], ENT_QUOTES, 'UTF-8') ?></td>

                            <td><?= htmlspecialchars($pret['date_retour_prevue'], ENT_QUOTES, 'UTF-8') ?></td>

                            <td>
                                <?php
                                // En base le statut est "en_cours" : on normalise en "en cours"
                                $statutPret = strtolower(str_replace('_', ' ', (string) $pret['statut']));

                                // Prêt en cours dont la date de retour est dépassée
                                if ($statutPret === 'en cours' && (string) $pret['date_retour_prevue'] < date('Y-m-d')) {
                                    $statutPret = 'en retard';
                                }
                                $badge = 'bg-secondary';

                                if ($statutPret === 'en cours') {
                                    $badge = 'bg-primary';
                                } elseif ($statutPret === 'en retard') {
                                    $badge = 'bg-danger';
                                } elseif ($statutPret === 'rendu') {
                                    $badge = 'bg-success';
                                }
                                ?>

                                <span class="badge <?= $badge ?>">
                                    <?= htmlspecialchars($statutPret, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td>
                                <a href="/prets/<?= $pret['id'] ?>" class="btn btn-sm btn-outline-primary">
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

            <nav aria-label="Pagination des prêts">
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
            Aucun prêt ne correspond à votre recherche.
        </div>

    <?php } ?>

</div>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>