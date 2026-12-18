<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Pret
{
    // Statuts enregistrés en base (table statut_pret)
    public const STATUT_EN_COURS = 'en_cours';
    public const STATUT_RENDU = 'rendu';
    public const STATUT_ANNULE = 'annule';

    /**
     * Transitions de statut autorisées : statut actuel => statuts possibles.
     * "rendu" et "annule" sont définitifs. ("en retard" n'est pas un statut :
     * c'est un prêt en cours dont la date de retour est dépassée.)
     */
    public const TRANSITIONS = [
        self::STATUT_EN_COURS => [self::STATUT_RENDU, self::STATUT_ANNULE],
        self::STATUT_RENDU => [],
        self::STATUT_ANNULE => [],
    ];

    private PDO $db;

    // Même connexion que le prêt : statut et historique dans une seule transaction
    private HistoriquePret $historique;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->historique = new HistoriquePret($db);
    }

    /**
     * "En cours" / "en_cours" / "EN_COURS" -> "en_cours".
     */
    public static function normaliserStatut(string $statut): string
    {
        return str_replace(' ', '_', strtolower(trim($statut)));
    }

    /**
     * Statuts vers lesquels un prêt peut passer depuis $statutActuel.
     *
     * @return list<string>
     */
    public static function transitionsPossibles(string $statutActuel): array
    {
        return self::TRANSITIONS[self::normaliserStatut($statutActuel)] ?? [];
    }

    public static function transitionAutorisee(string $de, string $vers): bool
    {
        return in_array(self::normaliserStatut($vers), self::transitionsPossibles($de), true);
    }

    /**
     * Change le statut d'un prêt si la transition est autorisée, et enregistre
     * le changement dans l'historique. Les deux écritures sont faites ensemble
     * (transaction) : jamais de statut changé sans sa ligne d'historique.
     *
     * @param int $idUtilisateur auteur du changement (bibliothécaire / admin)
     * @return array{succes: bool, message: string}
     */
    public function changerStatut(int $idPret, string $nouveauStatut, int $idUtilisateur): array
    {
        $nouveauStatut = self::normaliserStatut($nouveauStatut);

        try {
            $this->db->beginTransaction();

            // 1. Statut actuel du prêt
            $stmt = $this->db->prepare(
                'SELECT p.id_statut, s.nom
                FROM pret p
                INNER JOIN statut_pret s ON s.id = p.id_statut
                WHERE p.id = :id'
            );
            $stmt->execute([':id' => $idPret]);
            $actuel = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($actuel === false) {
                $this->db->rollBack();

                return ['succes' => false, 'message' => 'Prêt introuvable.'];
            }

            $statutActuel = self::normaliserStatut((string) $actuel['nom']);

            // 2. Transition autorisée ?
            if (!self::transitionAutorisee($statutActuel, $nouveauStatut)) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Changement de statut interdit : « ' . $statutActuel
                        . ' » vers « ' . $nouveauStatut . ' ».'
                ];
            }

            // 3. Identifiant du nouveau statut
            $idNouveau = $this->idStatut($nouveauStatut);

            if ($idNouveau === null) {
                $this->db->rollBack();

                return ['succes' => false, 'message' => 'Statut « ' . $nouveauStatut . ' » introuvable.'];
            }

            // 4. Mise à jour, seulement si le statut n'a pas changé entre-temps
            $stmt = $this->db->prepare(
                'UPDATE pret SET id_statut = :nouveau WHERE id = :id AND id_statut = :ancien'
            );
            $stmt->execute([
                ':nouveau' => $idNouveau,
                ':id' => $idPret,
                ':ancien' => (int) $actuel['id_statut'],
            ]);

            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();

                return ['succes' => false, 'message' => 'Le statut de ce prêt a changé entre-temps.'];
            }

            // 5. Historique (une erreur ici annule aussi la mise à jour)
            $this->historique->enregistrer($idPret, (int) $actuel['id_statut'], $idNouveau, $idUtilisateur);

            $this->db->commit();

            return ['succes' => true, 'message' => 'Statut du prêt mis à jour.'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return ['succes' => false, 'message' => 'Une erreur est survenue lors du changement de statut.'];
        }
    }

    /**
     * Historique des statuts d'un prêt, du plus ancien au plus récent.
     *
     * @return list<array<string, mixed>>
     */
    public function historique(int $idPret): array
    {
        return $this->historique->listerParPret($idPret);
    }

    /** Identifiant d'un statut à partir de son nom ("en_cours", "en cours"…). */
    private function idStatut(string $nom): ?int
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM statut_pret WHERE REPLACE(LOWER(TRIM(nom)), ' ', '_') = :nom LIMIT 1"
        );
        $stmt->execute([':nom' => self::normaliserStatut($nom)]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function rechercher(
        string $recherche = '',
        string $statut = '',
        string $dateDebut = '',
        string $dateFin = '',
        string $tri = 'date_pret',
        string $ordre = 'DESC',
        int $limite = 10,
        int $offset = 0,
        int $idAdherent = 0
    ): array {
        $sql = "SELECT *
            FROM v_prets
            WHERE 1 = 1";

        $params = [];

        if ($recherche !== '') {
            $sql .= " AND (
                titre_livre LIKE :recherche
                OR nom_adherent LIKE :recherche
                OR prenom_adherent LIKE :recherche
                OR (prenom_adherent || ' ' || nom_adherent) LIKE :recherche
            )";

            $params[':recherche'] = '%' . $recherche . '%';
        }

        if ($statut !== '') {
            if ($statut === 'en retard') {
                $sql .= " AND LOWER(statut) IN ('en cours', 'en_cours')
                    AND date_retour_prevue < DATE('now')";
            } else {
                $sql .= " AND REPLACE(LOWER(statut), '_', ' ') = LOWER(:statut)";
                $params[':statut'] = $statut;
            }
        }

        if ($dateDebut !== '') {
            $sql .= " AND date_pret >= :dateDebut";
            $params[':dateDebut'] = $dateDebut;
        }

        if ($dateFin !== '') {
            $sql .= " AND date_pret <= :dateFin";
            $params[':dateFin'] = $dateFin . ' 23:59:59';
        }

        // Un adhérent ne voit que ses propres prêts
        if ($idAdherent > 0) {
            $sql .= " AND id_utilisateur = :idAdherent";
            $params[':idAdherent'] = $idAdherent;
        }

        $colonnesAutorisees = [
            'date_pret',
            'date_retour_prevue',
            'titre_livre',
            'nom_adherent',
            'statut'
        ];

        if (!in_array($tri, $colonnesAutorisees, true)) {
            $tri = 'date_pret';
        }

        $ordre = strtoupper($ordre);

        if ($ordre !== 'ASC' && $ordre !== 'DESC') {
            $ordre = 'DESC';
        }

        $sql .= " ORDER BY $tri $ordre LIMIT :limite OFFSET :offset";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur);
        }

        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compter(
        string $recherche = '',
        string $statut = '',
        string $dateDebut = '',
        string $dateFin = '',
        int $idAdherent = 0
    ): int {
        $sql = "SELECT COUNT(*)
            FROM v_prets
            WHERE 1 = 1";

        $params = [];

        if ($recherche !== '') {
            $sql .= " AND (
                titre_livre LIKE :recherche
                OR nom_adherent LIKE :recherche
                OR prenom_adherent LIKE :recherche
                OR (prenom_adherent || ' ' || nom_adherent) LIKE :recherche
            )";

            $params[':recherche'] = '%' . $recherche . '%';
        }

        if ($statut !== '') {
            if ($statut === 'en retard') {
                $sql .= " AND LOWER(statut) IN ('en cours', 'en_cours')
                    AND date_retour_prevue < DATE('now')";
            } else {
                $sql .= " AND REPLACE(LOWER(statut), '_', ' ') = LOWER(:statut)";
                $params[':statut'] = $statut;
            }
        }

        if ($dateDebut !== '') {
            $sql .= " AND date_pret >= :dateDebut";
            $params[':dateDebut'] = $dateDebut;
        }

        if ($dateFin !== '') {
            $sql .= " AND date_pret <= :dateFin";
            $params[':dateFin'] = $dateFin . ' 23:59:59';
        }

        // Un adhérent ne voit que ses propres prêts
        if ($idAdherent > 0) {
            $sql .= " AND id_utilisateur = :idAdherent";
            $params[':idAdherent'] = $idAdherent;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Suggestions pour la recherche de la liste des prêts :
     * titres des livres et noms complets des adhérents ayant des prêts.
     *
     * @return list<string>
     */
    public function suggestionsRecherche(int $idAdherent = 0): array
    {
        $filtre = $idAdherent > 0 ? ' AND id_utilisateur = :idAdherent' : '';

        $sql = "SELECT titre_livre AS libelle
                FROM v_prets
                WHERE titre_livre IS NOT NULL" . $filtre . "
            UNION
            SELECT prenom_adherent || ' ' || nom_adherent
                FROM v_prets
                WHERE prenom_adherent IS NOT NULL
                AND nom_adherent IS NOT NULL" . $filtre . "
            ORDER BY libelle";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($idAdherent > 0 ? [':idAdherent' => $idAdherent] : []);

        return array_values(array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN)));
    }

    public function trouver(int $id): ?array
    {
        $sql = "SELECT *
            FROM v_prets
            WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $pret = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($pret === false) {
            return null;
        }

        return $pret;
    }

    /**
     * Enregistrer un prêt effectué par un bibliothécaire
     * au nom d'un adhérent.
     */
    public function creer(
        int $idLivre,
        int $idUtilisateur,
        int $idBibliothecaire
    ): array {
        try {
            $this->db->beginTransaction();

            // 1. Vérifier que le livre existe et n'est pas supprimé
            $sql = "SELECT nombre_exemplaires
                FROM livre
                WHERE id = :id
                AND deleted_at IS NULL";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $idLivre]);

            $livre = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($livre === false) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Livre introuvable.'
                ];
            }

            // 2. Vérifier le nombre d'exemplaires disponibles
            $sql = "SELECT COUNT(*)
                FROM pret p
                INNER JOIN statut_pret s ON s.id = p.id_statut
                WHERE p.id_livre = :id_livre
                AND LOWER(s.nom) IN ('en cours', 'en_cours')";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_livre' => $idLivre]);

            $empruntes = (int) $stmt->fetchColumn();

            if ($empruntes >= (int) $livre['nombre_exemplaires']) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Aucun exemplaire disponible.'
                ];
            }

            // 3. L'adhérent doit exister et ne pas être dans la corbeille ;
            //    son email est copié dans le prêt (règle de la corbeille)
            $stmt = $this->db->prepare(
                'SELECT email FROM utilisateur WHERE id = :id AND deleted_at IS NULL'
            );
            $stmt->execute([':id' => $idUtilisateur]);
            $emailEmprunteur = $stmt->fetchColumn();

            if ($emailEmprunteur === false) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Adhérent introuvable.'
                ];
            }

            // 4. Vérifier que l'adhérent n'a pas déjà 3 prêts en cours
            $sql = "SELECT COUNT(*)
                FROM pret p
                INNER JOIN statut_pret s ON s.id = p.id_statut
                WHERE p.id_utilisateur = :id_utilisateur
                AND LOWER(s.nom) IN ('en cours', 'en_cours')";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_utilisateur' => $idUtilisateur
            ]);

            $nombrePrets = (int) $stmt->fetchColumn();

            if ($nombrePrets >= 3) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Cet adhérent a déjà atteint la limite de 3 prêts.'
                ];
            }

            // 5. Récupérer le statut initial
            $sql = "SELECT id
                FROM statut_pret
                WHERE LOWER(nom) IN ('en cours', 'en_cours')
                LIMIT 1";

            $stmt = $this->db->query($sql);
            $idStatut = $stmt->fetchColumn();

            if ($idStatut === false) {
                $this->db->rollBack();

                return [
                    'succes' => false,
                    'message' => 'Statut en cours introuvable.'
                ];
            }

            // 6. Enregistrer le prêt avec le bibliothécaire
            $sql = "INSERT INTO pret (
                    id_livre,
                    id_utilisateur,
                    email_emprunteur,
                    id_bibliothecaire,
                    date_retour_prevue,
                    id_statut
                )
                VALUES (
                    :id_livre,
                    :id_utilisateur,
                    :email_emprunteur,
                    :id_bibliothecaire,
                    DATE('now', '+14 days'),
                    :id_statut
                )";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':id_livre' => $idLivre,
                ':id_utilisateur' => $idUtilisateur,
                ':email_emprunteur' => (string) $emailEmprunteur,
                ':id_bibliothecaire' => $idBibliothecaire,
                ':id_statut' => $idStatut
            ]);

            $idPret = (int) $this->db->lastInsertId();

            // 7. Historique : création du prêt (pas d'ancien statut)
            $this->historique->enregistrer($idPret, null, (int) $idStatut, $idBibliothecaire);

            $this->db->commit();

            return [
                'succes' => true,
                'message' => 'Prêt enregistré avec succès.',
                'id_pret' => $idPret
            ];

        } catch (\Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return [
                'succes' => false,
                'message' => 'Une erreur est survenue lors de l’enregistrement du prêt.'
            ];
        }
    }

    /**
     * Enregistrer le retour d'un livre : en_cours -> rendu (historique compris).
     *
     * @param int $idUtilisateur bibliothécaire / admin qui valide le retour
     */
    public function retourner(int $id, int $idUtilisateur = 0): bool
    {
        return $this->changerStatut($id, self::STATUT_RENDU, $idUtilisateur)['succes'];
    }

    public function aDejaEmprunte(
        int $idLivre,
        int $idUtilisateur
    ): bool {
        $sql = "SELECT COUNT(*)
            FROM pret p
            INNER JOIN statut_pret s ON s.id = p.id_statut
            WHERE p.id_livre = :id_livre
            AND p.id_utilisateur = :id_utilisateur
            AND LOWER(s.nom) IN ('en cours', 'en_cours')";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id_livre' => $idLivre,
            ':id_utilisateur' => $idUtilisateur
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }
    public function listerTous(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $sql = "SELECT * FROM v_prets WHERE 1=1";

        $data = [];

        if ($statut != null) {
            $sql .= " AND REPLACE(LOWER(statut), '_', ' ') = LOWER(:statut)";
            $data[':statut'] = str_replace('_', ' ', $statut);
        }

        $sql .= " ORDER BY date_pret DESC";

        if ($limite != null) {
            $sql .= " LIMIT :limite OFFSET :decalage";
        }

        $stmt = $this->db->prepare($sql);

        if ($statut != null) {
            $stmt->bindValue(':statut', $data[':statut'], PDO::PARAM_STR);
        }

        if ($limite != null) {
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':decalage', $decalage, PDO::PARAM_INT);
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function valider(array $data, string $action = 'creation'): array
    {
        $erreurs = [];

        if ($action === 'creation') {
            if (!isset($data['id_livre']) || (int) $data['id_livre'] <= 0) {
                $erreurs['id_livre'] = 'livre obligatoire';
            }

            if (!isset($data['id_utilisateur']) || (int) $data['id_utilisateur'] <= 0) {
                $erreurs['id_utilisateur'] = 'adhérent obligatoire';
            }
        }

        if ($action === 'modification') {
            if (!isset($data['statut']) || !is_string($data['statut'])) {
                $erreurs['statut'] = 'statut obligatoire';
            } else {
                $statut = self::normaliserStatut($data['statut']);

                $statutsAutorises = [
                    self::STATUT_EN_COURS,
                    self::STATUT_RENDU,
                    self::STATUT_ANNULE
                ];

                if (!in_array($statut, $statutsAutorises, true)) {
                    $erreurs['statut'] = 'statut invalide';
                }
            }
        }

        return $erreurs;
    }
}