<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Token
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // function to verify token of email
    public function verifyEmail(string $token): bool
    {
        $tokenHash = hash('sha256', $token);
        $now = date('Y-m-d H:i:s');

        try {
            $this->db->beginTransaction();

            // Vérifier le token de vérification d'email
            $sql = "
                SELECT t.id, t.id_utilisateur
                FROM token t
                INNER JOIN type_token tt ON tt.id = t.id_type
                WHERE t.token_hash = ?
                AND tt.nom = 'verification-email'
                AND t.expire_le > ?
                AND t.utilise_le IS NULL
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$tokenHash, $now]);

            $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$tokenData) {
                $this->db->rollBack();
                return false;
            }

            // Mettre à jour la vérification de l'email
            $sql = "
                UPDATE utilisateur
                SET email_verified_at = ?
                WHERE id = ?
                AND deleted_at IS NULL
                AND email_verified_at IS NULL
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $now,
                $tokenData['id_utilisateur']
            ]);

            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            // Marquer le token comme utilisé
            $sql = "
                UPDATE token
                SET utilise_le = ?
                WHERE id = ?
                AND utilise_le IS NULL
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $now,
                $tokenData['id']
            ]);

            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();

            return true;

        } catch (\Throwable $th) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $th;
        }
    }

    // function to count and save number of password request modif
    public function tokenRequest(string $email, string $typeToken): bool
    {
        // Normaliser l'adresse e-mail
        $emailHash = hash('sha256', strtolower(trim($email)));

        // Limite : 3 demandes sur 15 minutes
        $limit = 3;

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $since = $now->modify('-15 minutes')->format('Y-m-d H:i:s');
        $requestedAt = $now->format('Y-m-d H:i:s');

        // get the type token by name
        $sql = "
            SELECT id
            FROM type_token
            WHERE nom = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$typeToken]);

        $type = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$type) {
            throw new \RuntimeException(
                "Le type de token" . $typeToken . "n'existe pas."
            );
        }

        $idType = (int) $type['id'];

        try {
            $this->db->beginTransaction();

            // Compter les demandes des 15 dernières minutes
            $sql = "
                SELECT COUNT(*)
                FROM token_requests
                WHERE email_hash = ?
                AND id_type_token = ?
                AND requested_at >= ?
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$emailHash, $idType, $since]);

            $total = (int) $stmt->fetchColumn();

            // Limite atteinte
            if ($total >= $limit) {
                $this->db->commit();
                return false;
            }

            // Enregistrer cette nouvelle demande
            $sql = "
                INSERT INTO token_requests (
                    email_hash,
                    id_type_token,
                    requested_at
                )
                VALUES (?, ?, ?)
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$emailHash, $idType, $requestedAt]);

            $this->db->commit();

            return true;

        } catch (\Throwable $th) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $th;
        }
    }

    // function to reset password of utilisateur
    public function resetPassword(
        string $token,
        string $passwordHash
    ): bool {
        $tokenHash = hash('sha256', $token);
        $now = date('Y-m-d H:i:s');

        try {
            $this->db->beginTransaction();

            // Vérifier le token
            $sql = "
                SELECT t.id, t.id_utilisateur
                FROM token t
                INNER JOIN type_token tt ON tt.id = t.id_type
                WHERE t.token_hash = ?
                AND tt.nom = 'reset-password'
                AND t.expire_le > ?
                AND t.utilise_le IS NULL
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$tokenHash, $now]);

            $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$tokenData) {
                $this->db->rollBack();
                return false;
            }

            // Modifier le mot de passe de l'utilisateur
            $sql = "
                UPDATE utilisateur
                SET mdp = ?
                WHERE id = ?
                AND deleted_at IS NULL
            ";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                $passwordHash,
                $tokenData['id_utilisateur']
            ]);

            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            // Marquer le token comme utilisé
            $sql = "
                UPDATE token
                SET utilise_le = ?
                WHERE id = ?
                AND utilise_le IS NULL
            ";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                $now,
                $tokenData['id']
            ]);

            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();

            return true;

        } catch (\Throwable $th) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $th;
        }
    }

    // function to verify if token is valid
    public function verifyToken(string $token, string $typeToken): ?array
    {
        $tokenHash = hash('sha256', $token);

        $sql = "
            SELECT t.id, t.id_utilisateur
            FROM token t
            INNER JOIN type_token tt ON tt.id = t.id_type
            WHERE t.token_hash = ?
            AND tt.nom = ?
            AND t.expire_le > ?
            AND t.utilise_le IS NULL
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $tokenHash,
            $typeToken,
            date('Y-m-d H:i:s')
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Génère un token de réinitialisation par email.
     *
     * @return string|null Le token en clair ou null si utilisateur introuvable.
     */
    public function createTokenByEmail(string $email, string $typeToken): ?string
    {
        // 1. Rechercher l'utilisateur
        $sql = "
            SELECT *
            FROM utilisateur
            WHERE email = ?
            AND deleted_at IS NULL
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        $idUtilisateur = (int) $user['id'];

        // 2. Récupérer le type de token
        $sql = "
            SELECT id
            FROM type_token
            WHERE nom = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$typeToken]);

        $type = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$type) {
            throw new \RuntimeException(
                "Le type de token" . $typeToken . "n'existe pas."
            );
        }

        $idType = (int) $type['id'];

        // verifier si le token à créer est pour l'email
        if ($user['email_verified_at'] != null && $typeToken == 'verification-email') {
            throw new \RuntimeException(
                "Votre email est déjà vérifié"
            );
        }

        // 3. Générer un token sécurisé
        $token = bin2hex(random_bytes(32));

        // 4. Calculer le hash du token
        $tokenHash = hash('sha256', $token);

        // 5. Définir l'expiration (30 minutes)
        $expireLe = date(
            'Y-m-d H:i:s',
            time() + (30 * 60)
        );

        // 6. Enregistrer le nouveau token
        $this->db->beginTransaction();

        try {
            // Supprimer les anciens tokens de réinitialisation
            $sql = "
                DELETE FROM token
                WHERE id_utilisateur = ?
                AND id_type = ?
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$idUtilisateur, $idType]);

            // Insérer le nouveau token
            $sql = "
                INSERT INTO token (
                    id_utilisateur,
                    id_type,
                    token_hash,
                    expire_le
                )
                VALUES (?, ?, ?, ?)
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $idUtilisateur,
                $idType,
                $tokenHash,
                $expireLe
            ]);

            $this->db->commit();

            // Retourner le token en clair pour l'email
            return $token;

        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
