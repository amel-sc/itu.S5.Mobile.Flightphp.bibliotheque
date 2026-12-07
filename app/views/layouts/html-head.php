<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($titre ?? 'Bibliothèque', ENT_QUOTES, 'UTF-8') ?></title>

    <link rel="stylesheet" href="/assets/bootstrap/css/bootstrap.min.css">
    <!-- <link rel="stylesheet" href="/assets/bootstrap/css/app.css"> -->
</head>

<body>

    <?php require __DIR__ . '/nav.php'; ?>

    <main class="flex-grow-1 p-4">

        <?php if (isset($messageFlash)) { ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($messageFlash, ENT_QUOTES, 'UTF-8') ?>

                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        <?php } ?>