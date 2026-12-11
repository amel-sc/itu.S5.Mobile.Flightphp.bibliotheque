<?php


//  * À inclure après avoir défini :
//  *   $etatVide = [
//  *       'icone'       => 'livre',               // nom pour icone(), 'vide' par défaut
//  *       'titre'       => 'Aucun livre trouvé',
//  *       'message'     => 'Essayez un autre mot-clé…',
//  *       'lien'        => '/livres',             // optionnel : action proposée
//  *       'libelleLien' => 'Réinitialiser',       // optionnel
//  *       'compact'     => true,                  // optionnel : version réduite (dans une carte)
//  *   ];
 

$etatVideIcone = (string) ($etatVide['icone'] ?? 'vide');
$etatVideLien = (string) ($etatVide['lien'] ?? '');
$etatVideLibelle = (string) ($etatVide['libelleLien'] ?? '');
?>

<div class="etat-vide<?= !empty($etatVide['compact']) ? ' etat-vide-compact' : '' ?>">
    <div class="etat-vide-illustration" aria-hidden="true">
        <?= icone($etatVideIcone) ?>
    </div>

    <h2 class="etat-vide-titre">
        <?= htmlspecialchars((string) ($etatVide['titre'] ?? 'Aucune donnée'), ENT_QUOTES, 'UTF-8') ?>
    </h2>

    <?php if (!empty($etatVide['message'])) { ?>
        <p class="etat-vide-message">
            <?= htmlspecialchars((string) $etatVide['message'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php } ?>

    <?php if ($etatVideLien !== '' && $etatVideLibelle !== '') { ?>
        <a href="<?= htmlspecialchars($etatVideLien, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary">
            <?= htmlspecialchars($etatVideLibelle, ENT_QUOTES, 'UTF-8') ?>
        </a>
    <?php } ?>
</div>
