            </div>
        </section>

    </div>

    <script nonce="<?= htmlspecialchars($nonce ?? '', ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/password.js"></script>
    <script nonce="<?= htmlspecialchars($nonce ?? '', ENT_QUOTES, 'UTF-8') ?>"
        src="/assets/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Notification de succès : se ferme seule après 5 s (l'erreur reste affichée) -->
    <script nonce="<?= htmlspecialchars($nonce ?? '', ENT_QUOTES, 'UTF-8') ?>">
        document.querySelectorAll('.notification.alert-success').forEach(function (notification) {
            setTimeout(function () {
                bootstrap.Alert.getOrCreateInstance(notification).close();
            }, 5000);
        });
    </script>

</body>

</html>
