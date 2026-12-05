<?php require __DIR__ . '/../layouts/html-head.php' ?>
<?php require __DIR__ . '/../layouts/header.php' ?>

<div class="container">
    <h1>Liste des formations</h1>

    <div class="table-responsive">
        <table class="table">
        <thead>
            <tr>
                <th scope="col">#</th>
                <th scope="col">Titre</th>
                <th scope="col">Description</th>
                <th scope="col">Niveau</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($formations as $formation) { ?>
                <tr>
                    <th scope="row"><?= $formation['id'] ?></th>
                    <td><?= $formation['titre'] ?></td>
                    <td><?= $formation['description'] ?></td>
                    <td><?= $formation['niveau'] ?></td>
                </tr>
            <?php } ?>
        </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>