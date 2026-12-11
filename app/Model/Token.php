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

    public function verifyToken(string $token): ?array
    {
        $tokenHash = hash('sha256', $token);

        $sql = "
            SELECT t.id, t.id_utilisateur
            FROM token t
            INNER JOIN type_token tt ON tt.id = t.id_type
            WHERE t.token_hash = ?
            AND tt.nom = 'reset_password'
            AND t.expire_le > ?
            AND t.utilise_le IS NULL
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $tokenHash,
            date('Y-m-d H:i:s')
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Génère un token de réinitialisation par email.
     *
     * @return string|null Le token en clair ou null si utilisateur introuvable.
     */
    public function createTokenByEmail(string $email): ?string
    {
        // 1. Rechercher l'utilisateur
        $sql = "
            SELECT id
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
        $stmt->execute(['reset-password']);

        $type = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$type) {
            throw new \RuntimeException(
                "Le type de token reset-password n'existe pas."
            );
        }

        $idType = (int) $type['id'];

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
