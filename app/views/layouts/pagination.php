<?php

/**
 * Pagination compacte : « Précédent | Page X sur Y | Suivant ».
 *
 * À inclure dans une liste après avoir défini :
 *   $pagination        instance de App\Helpers\Pagination
 *   $libellePagination (optionnel) texte pour les lecteurs d'écran, ex. "Pagination des livres"
 */

$pageActuelle = $pagination->getCurrentPage();
$totalPages = $pagination->getTotalPages();
?>

<?php if ($totalPages > 1) { ?>

    <nav aria-label="<?= htmlspecialchars($libellePagination ?? 'Pagination', ENT_QUOTES, 'UTF-8') ?>">
        <ul class="pagination justify-content-center align-items-center">

            <li class="page-item <?= $pageActuelle <= 1 ? 'disabled' : '' ?>">
                <?php if ($pageActuelle > 1) { ?>
                    <a class="page-link" rel="prev"
                        href="<?= htmlspecialchars($pagination->url($pageActuelle - 1), ENT_QUOTES, 'UTF-8') ?>">
                        ‹ Précédent
                    </a>
                <?php } else { ?>
                    <span class="page-link" aria-disabled="true">‹ Précédent</span>
                <?php } ?>
            </li>

            <li class="page-item active" aria-current="page">
                <span class="page-link page-actuelle">
                    Page <?= (int) $pageActuelle ?> sur <?= (int) $totalPages ?>
                </span>
            </li>

            <li class="page-item <?= $pageActuelle >= $totalPages ? 'disabled' : '' ?>">
                <?php if ($pageActuelle < $totalPages) { ?>
                    <a class="page-link" rel="next"
                        href="<?= htmlspecialchars($pagination->url($pageActuelle + 1), ENT_QUOTES, 'UTF-8') ?>">
                        Suivant ›
                    </a>
                <?php } else { ?>
                    <span class="page-link" aria-disabled="true">Suivant ›</span>
                <?php } ?>
            </li>

        </ul>
    </nav>

<?php } ?>
