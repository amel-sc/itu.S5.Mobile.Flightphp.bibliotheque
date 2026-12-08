<div class="modal fade" id="modalConfirmation" tabindex="-1" aria-labelledby="modalConfirmationLabel"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="modalConfirmationLabel">
                    Confirmation de suppression
                </h5>

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer">
                </button>
            </div>

            <div class="modal-body">
                <p id="modalConfirmationMessage">
                    Voulez-vous vraiment supprimer cet élément ?
                </p>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Annuler
                </button>

                <form id="formConfirmation" method="POST" action="">
                    <button type="submit" class="btn btn-danger">
                        Supprimer
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>