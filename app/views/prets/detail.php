<?php require __DIR__ . '/../layouts/html-head.php'; ?>

<?php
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
                    $pret['prenom_adherent'] . ' ' . $pret['nom_adherent'],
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

</div>

<?php require __DIR__ . '/../layouts/html-foot.php'; ?>
