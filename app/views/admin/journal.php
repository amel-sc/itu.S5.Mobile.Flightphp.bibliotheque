<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<?php
/**
 * Journal des actions (réservé à l'administrateur).
 *
 * @var list<array{date: string, action: string, badge: string, auteur: string, cible: string, details: list<string>}> $lignes
 * @var \App\Helpers\Pagination $pagination
 * @var array<string, string> $actions        code => libellé
 * @var list<array<string, mixed>> $utilisateurs
 * @var string $action
 * @var int $idUtilisateur
 * @var string $dateDebut
 * @var string $dateFin
 * @var string $fuseau
 */
$e = fn($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
$filtreActif = $action !== '' || $idUtilisateur > 0 || $dateDebut !== '' || $dateFin !== '';
?>

<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1>Journal des actions</h1>
            <p class="page-soustitre mb-0">Connexions, créations, modifications et suppressions.</p>
        </div>

        <span class="date-donnees">
            <?= icone('horloge') ?>
            Heures affichées en <?= $e($fuseau) ?>
        </span>
    </div>

    <!-- Filtres -->
    <form method="GET" action="/admin/journal" class="row g-3 mb-4">

        <div class="col-md-3">
            <label for="filtre-action" class="form-label">Action</label>
            <select name="action" id="filtre-action" class="form-select">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $code => $libelle) { ?>
                    <option value="<?= $e($code) ?>" <?= $action === $code ? 'selected' : '' ?>>
                        <?= $e($libelle) ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="col-md-3">
            <label for="filtre-utilisateur" class="form-label">Utilisateur</label>
            <select name="utilisateur" id="filtre-utilisateur" class="form-select">
                <option value="">Tous les utilisateurs</option>
                <?php foreach ($utilisateurs as $utilisateur) { ?>
                    <option value="<?= (int) $utilisateur['id'] ?>" <?= $idUtilisateur === (int) $utilisateur['id'] ? 'selected' : '' ?>>
                        <?= $e($utilisateur['prenom'] . ' ' . $utilisateur['nom'] . ' (' . $utilisateur['email'] . ')') ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="col-md-2">
            <label for="filtre-debut" class="form-label">Du</label>
            <input type="date" name="date_debut" id="filtre-debut" class="form-control" value="<?= $e($dateDebut) ?>">
        </div>

        <div class="col-md-2">
            <label for="filtre-fin" class="form-label">Au</label>
            <input type="date" name="date_fin" id="filtre-fin" class="form-control" value="<?= $e($dateFin) ?>">
        </div>

        <div class="col-md-2 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-primary w-100">Filtrer</button>
            <?php if ($filtreActif) { ?>
                <a href="/admin/journal" class="btn btn-outline-secondary" title="Retirer les filtres">✕</a>
            <?php } ?>
        </div>

    </form>

    <p>
        <strong><?= $pagination->getTotalItems() ?></strong>
        action(s) enregistrée(s).
    </p>

    <?php if (count($lignes) > 0) { ?>

        <div class="table-responsive">

            <table class="table table-striped table-hover align-middle">

                <thead class="table-dark">
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Action</th>
                        <th scope="col">Utilisateur</th>
                        <th scope="col">Cible</th>
                        <th scope="col">Détails</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($lignes as $ligne) { ?>
                        <tr>
                            <td class="text-nowrap"><?= $e($ligne['date']) ?></td>
                            <td>
                                <span class="badge <?= $e($ligne['badge']) ?>"><?= $e($ligne['action']) ?></span>
                            </td>
                            <td><?= $e($ligne['auteur']) ?></td>
                            <td class="text-nowrap"><?= $e($ligne['cible']) ?></td>
                            <td class="small">
                                <?php foreach ($ligne['details'] as $detail) { ?>
                                    <div><?= $e($detail) ?></div>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>

            </table>

        </div>

        <!-- Pagination : Précédent | Page X sur Y | Suivant -->
        <?php $libellePagination = 'Pagination du journal'; ?>
        <?php require __DIR__ . '/../layouts/pagination.php'; ?>

    <?php } else { ?>

        <div class="alert alert-info">
            <?= $filtreActif
                ? 'Aucune action ne correspond à ces filtres.'
                : 'Aucune action enregistrée pour le moment.' ?>
        </div>

    <?php } ?>

</div>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>