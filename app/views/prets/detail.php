<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<?php
/** @var array<string, mixed> $pret  fourni par PretController::show() */
$statutNormalise = strtolower(str_replace('_', ' ', (string) $pret['statut']));

// Prêt en cours dont la date de retour est dépassée
if ($statutNormalise === 'en cours' && (string) $pret['date_retour_prevue'] < date('Y-m-d')) {
    $statutNormalise = 'en retard';
}

$estGestion = in_array($role ?? 'visiteur', ['admin', 'bibliothecaire'], true);
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Détails du prêt</h1>

        <a href="/prets" class="btn btn-secondary">
            Retour à la liste
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            Informations du prêt
        </div>

        <div class="card-body">

            <p>
                <strong>Livre :</strong>
                <?= htmlspecialchars($pret['titre_livre'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>ISBN :</strong>
                <?= htmlspecialchars($pret['isbn'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Adhérent :</strong>
                <?= htmlspecialchars(
                    ($pret['nom_adherent'] !== null
                    ? $pret['prenom_adherent'] . ' ' . $pret['nom_adherent']
                    : $pret['email_emprunteur'] . ' (compte supprimé)'),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

            <p>
                <strong>Email :</strong>
                <?= htmlspecialchars($pret['email_adherent'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Date du prêt :</strong>
                <?= htmlspecialchars($pret['date_pret'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Retour prévu :</strong>
                <?= htmlspecialchars($pret['date_retour_prevue'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Statut :</strong>

                <?php
                $badge = 'bg-secondary';

                if ($statutNormalise === 'en cours') {
                    $badge = 'bg-primary';
                } elseif ($statutNormalise === 'en retard') {
                    $badge = 'bg-danger';
                } elseif ($statutNormalise === 'rendu') {
                    $badge = 'bg-success';
                }
                ?>

                <span class="badge <?= $badge ?>">
                    <?= htmlspecialchars($statutNormalise, ENT_QUOTES, 'UTF-8') ?>
                </span>
            </p>

            <?php if ($estGestion && ($statutNormalise === 'en cours' || $statutNormalise === 'en retard')) { ?>

                <form method="POST" action="/prets/<?= $pret['id'] ?>/retour">
                    <div class="form-check mb-3">
                        <input
                            type="checkbox"
                            class="form-check-input"
                            id="confirmer_retour"
                            name="confirmer_retour"
                            value="1"
                            required
                        >
                        <label class="form-check-label" for="confirmer_retour">
                            Je confirme avoir réceptionné ce livre.
                        </label>
                    </div>
                    <button type="submit" class="btn btn-success">
                        Valider le retour du livre
                    </button>
                </form>

            <?php } ?>

        </div>
    </div>

    <?php
    /** @var list<array<string, mixed>> $historique  fourni par PretController::show() */

    // Historique des statuts (chronologique : le plus ancien en haut)
    $libellesStatut = [
        'en_cours' => ['en cours', 'bg-primary'],
        'rendu' => ['rendu', 'bg-success'],
        'annule' => ['annulé', 'bg-secondary'],
    ];

    $badgeStatut = function (?string $nom) use ($libellesStatut): string {
        $cle = str_replace(' ', '_', strtolower(trim((string) $nom)));
        [$libelle, $classe] = $libellesStatut[$cle] ?? [(string) $nom, 'bg-secondary'];

        return '<span class="badge ' . $classe . '">'
            . htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') . '</span>';
    };

    // date_changement est en UTC (CURRENT_TIMESTAMP de SQLite)
    $dateLocale = function (string $dateUtc): string {
        $date = new DateTime($dateUtc, new DateTimeZone('UTC'));
        $date->setTimezone(new DateTimeZone(date_default_timezone_get()));

        return $date->format('d/m/Y à H:i');
    };
    ?>

    <section class="card mt-4" aria-labelledby="titre-historique">
        <div class="card-header" id="titre-historique">
            Historique du statut
        </div>

        <div class="card-body">

            <?php if (count($historique) > 0) { ?>

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Ancien statut</th>
                                <th scope="col">Nouveau statut</th>
                                <?php if ($estGestion) { ?>
                                    <th scope="col">Effectué par</th>
                                <?php } ?>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($historique as $changement) { ?>
                                <tr>
                                    <td class="text-nowrap">
                                        <time datetime="<?= htmlspecialchars((string) $changement['date_changement'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($dateLocale((string) $changement['date_changement']), ENT_QUOTES, 'UTF-8') ?>
                                        </time>
                                    </td>

                                    <td>
                                        <?php if ($changement['ancien_statut'] === null) { ?>
                                            <span class="text-secondary">— (création du prêt)</span>
                                        <?php } else { ?>
                                            <?= $badgeStatut((string) $changement['ancien_statut']) ?>
                                        <?php } ?>
                                    </td>

                                    <td><?= $badgeStatut((string) $changement['nouveau_statut']) ?></td>

                                    <?php if ($estGestion) { ?>
                                        <td>
                                            <?= $changement['nom_utilisateur'] !== null
                                                ? htmlspecialchars($changement['prenom_utilisateur'] . ' ' . $changement['nom_utilisateur'], ENT_QUOTES, 'UTF-8')
                                                : 'Utilisateur inconnu' ?>
                                        </td>
                                    <?php } ?>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

            <?php } else { ?>

                <p class="text-secondary mb-0">
                    Aucun changement de statut enregistré pour ce prêt.
                </p>

            <?php } ?>

        </div>
    </section>

</div>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>
