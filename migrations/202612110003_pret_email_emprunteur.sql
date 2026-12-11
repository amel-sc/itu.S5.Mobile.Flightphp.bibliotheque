-- =========================================
-- CORBEILLE : règle des données liées (utilisateur -> prêts)
--
--   Mise en corbeille d'un utilisateur : pret.id_utilisateur = NULL,
--     l'emprunteur reste connu grâce à pret.email_emprunteur.
--   Restauration : les prêts sont rattachés de nouveau grâce à l'email.
--   Suppression définitive : les prêts gardent NULL + email (historique conservé).
--
-- SQLite ne sait pas retirer un NOT NULL : la table pret est reconstruite.
-- Les vues qui lisent pret (v_livres, v_prets) sont recréées après.
-- =========================================

PRAGMA foreign_keys = OFF;

DROP VIEW IF EXISTS v_prets;
DROP VIEW IF EXISTS v_livres;

CREATE TABLE pret_nouveau (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre INTEGER NOT NULL,
    -- NULL quand l'emprunteur est dans la corbeille ou supprimé définitivement
    id_utilisateur INTEGER,
    -- Copie de l'email de l'emprunteur au moment du prêt
    email_emprunteur TEXT NOT NULL,
    id_bibliothecaire INTEGER,
    date_pret TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_retour_prevue TEXT NOT NULL,
    id_statut INTEGER NOT NULL,
    FOREIGN KEY (id_livre) REFERENCES livre(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE SET NULL,
    FOREIGN KEY (id_bibliothecaire) REFERENCES utilisateur(id) ON DELETE SET NULL,
    FOREIGN KEY (id_statut) REFERENCES statut_pret(id) ON DELETE RESTRICT
);

-- Copie des prêts existants, avec l'email actuel de leur emprunteur
INSERT INTO pret_nouveau (
    id, id_livre, id_utilisateur, email_emprunteur,
    id_bibliothecaire, date_pret, date_retour_prevue, id_statut
)
SELECT
    p.id, p.id_livre, p.id_utilisateur, COALESCE(u.email, ''),
    p.id_bibliothecaire, p.date_pret, p.date_retour_prevue, p.id_statut
FROM pret p
LEFT JOIN utilisateur u ON u.id = p.id_utilisateur;

DROP TABLE pret;

ALTER TABLE pret_nouveau RENAME TO pret;

CREATE INDEX IF NOT EXISTS idx_pret_statut_retour ON pret(id_statut, date_retour_prevue);

CREATE INDEX IF NOT EXISTS idx_pret_livre ON pret(id_livre);

-- Rattachement par email lors d'une restauration
CREATE INDEX IF NOT EXISTS idx_pret_email_emprunteur ON pret(email_emprunteur);

-- =========================================
-- VUE : LIVRES (inchangée, recréée car elle lit pret)
-- =========================================
CREATE VIEW v_livres AS
SELECT
    l.id,
    l.isbn,
    l.titre,
    l.annee,
    l.resume,
    l.id_auteur,
    l.id_genre,
    l.nombre_exemplaires,
    l.date_creation,
    l.deleted_at,
    a.nom AS nom_auteur,
    a.prenom AS prenom_auteur,
    g.nom AS nom_genre,
    (
        SELECT
            COUNT(*)
        FROM
            pret p
            INNER JOIN statut_pret sp ON sp.id = p.id_statut
        WHERE
            p.id_livre = l.id
            AND LOWER(sp.nom) IN ('en cours', 'en_cours')
    ) AS exemplaires_empruntes,
    l.nombre_exemplaires - (
        SELECT
            COUNT(*)
        FROM
            pret p
            INNER JOIN statut_pret sp ON sp.id = p.id_statut
        WHERE
            p.id_livre = l.id
            AND LOWER(sp.nom) IN ('en cours', 'en_cours')
    ) AS exemplaires_disponibles
FROM
    livre l
    INNER JOIN auteur a ON a.id = l.id_auteur
    INNER JOIN genre g ON g.id = l.id_genre;

-- =========================================
-- VUE : PRETS
-- LEFT JOIN : un prêt sans emprunteur rattaché (id_utilisateur NULL) reste visible,
-- son email vient alors de pret.email_emprunteur.
-- =========================================
CREATE VIEW v_prets AS
SELECT
    p.id,
    p.id_livre,
    p.id_utilisateur,
    p.id_bibliothecaire,
    p.date_pret,
    p.date_retour_prevue,
    p.id_statut,
    p.email_emprunteur,
    l.titre AS titre_livre,
    l.isbn,
    u.nom AS nom_adherent,
    u.prenom AS prenom_adherent,
    COALESCE(u.email, p.email_emprunteur) AS email_adherent,
    b.nom AS nom_bibliothecaire,
    b.prenom AS prenom_bibliothecaire,
    sp.nom AS statut
FROM
    pret p
    INNER JOIN livre l ON l.id = p.id_livre
    LEFT JOIN utilisateur u ON u.id = p.id_utilisateur
    LEFT JOIN utilisateur b ON b.id = p.id_bibliothecaire
    INNER JOIN statut_pret sp ON sp.id = p.id_statut;
