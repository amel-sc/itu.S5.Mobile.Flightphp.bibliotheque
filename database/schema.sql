PRAGMA foreign_keys = ON;

-- =========================================
-- 1. TABLE ROLE
-- =========================================
CREATE TABLE IF NOT EXISTS role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

-- =========================================
-- 2. TABLE LANGUE
-- =========================================
CREATE TABLE IF NOT EXISTS langue (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    nom TEXT NOT NULL
);

-- =========================================
-- 3. TABLE UTILISATEUR
-- =========================================
CREATE TABLE IF NOT EXISTS utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mdp TEXT NOT NULL,
    id_role INTEGER NOT NULL,
    id_langue INTEGER NOT NULL DEFAULT 1,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT DEFAULT NULL,
    FOREIGN KEY (id_role) REFERENCES role(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_langue) REFERENCES langue(id) ON DELETE RESTRICT
);

ALTER TABLE utilisateur
ADD COLUMN email_verified_at TEXT DEFAULT NULL;

-- =========================================
-- 4. TABLE GENRE
-- =========================================
CREATE TABLE IF NOT EXISTS genre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

-- =========================================
-- 5. TABLE AUTEUR
-- =========================================
CREATE TABLE IF NOT EXISTS auteur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT,
    date_naissance TEXT,
    biographie TEXT
);

-- =========================================
-- 6. TABLE LIVRE
-- =========================================
CREATE TABLE IF NOT EXISTS livre (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    isbn TEXT NOT NULL UNIQUE,
    titre TEXT NOT NULL,
    annee INTEGER,
    resume TEXT,
    id_auteur INTEGER NOT NULL,
    id_genre INTEGER NOT NULL,
    nombre_exemplaires INTEGER NOT NULL DEFAULT 1 CHECK (nombre_exemplaires >= 0),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT DEFAULT NULL,
    FOREIGN KEY (id_auteur) REFERENCES auteur(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_genre) REFERENCES genre(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_livre_titre ON livre(titre);

CREATE INDEX IF NOT EXISTS idx_livre_auteur ON livre(id_auteur);

CREATE INDEX IF NOT EXISTS idx_livre_genre ON livre(id_genre);

CREATE INDEX IF NOT EXISTS idx_livre_deleted_at ON livre(deleted_at);

-- =========================================
-- 7. TABLE STATUT_PRET
-- =========================================
CREATE TABLE IF NOT EXISTS statut_pret (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

-- =========================================
-- 8. TABLE PRET
-- =========================================
CREATE TABLE IF NOT EXISTS pret (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_livre INTEGER NOT NULL,
    -- NULL quand l'emprunteur est dans la corbeille ou supprimé définitivement
    id_utilisateur INTEGER,
    -- Copie de l'email de l'emprunteur : rattachement lors d'une restauration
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

CREATE INDEX IF NOT EXISTS idx_pret_statut_retour ON pret(id_statut, date_retour_prevue);

CREATE INDEX IF NOT EXISTS idx_pret_livre ON pret(id_livre);

CREATE INDEX IF NOT EXISTS idx_pret_email_emprunteur ON pret(email_emprunteur);

-- =========================================
-- 8 bis. TABLE HISTORIQUE_PRET
-- Une ligne à chaque changement de statut d'un prêt
-- (ancien statut NULL à la création du prêt)
-- =========================================
CREATE TABLE IF NOT EXISTS historique_pret (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_pret INTEGER NOT NULL,
    id_ancien_statut INTEGER,
    id_nouveau_statut INTEGER NOT NULL,
    id_utilisateur INTEGER,
    date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pret) REFERENCES pret(id) ON DELETE CASCADE,
    FOREIGN KEY (id_ancien_statut) REFERENCES statut_pret(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_nouveau_statut) REFERENCES statut_pret(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE SET NULL,
    CHECK (id_ancien_statut IS NULL OR id_ancien_statut <> id_nouveau_statut)
);

CREATE INDEX IF NOT EXISTS idx_historique_pret ON historique_pret(id_pret, date_changement);

-- =========================================
-- 9. TABLE TYPE_TOKEN
-- =========================================
CREATE TABLE IF NOT EXISTS type_token (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

-- =========================================
-- 10. TABLE TOKEN
-- =========================================
CREATE TABLE IF NOT EXISTS token (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL,
    id_type INTEGER NOT NULL,
    token_hash TEXT NOT NULL,
    expire_le TEXT NOT NULL,
    utilise_le TEXT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE,
    FOREIGN KEY (id_type) REFERENCES type_token(id) ON DELETE RESTRICT
);

-- =========================================
-- 10. TABLE TOKEN REQUEST
-- 10 bis. TABLE PASSWORD_RESET_REQUESTS
-- =========================================
CREATE TABLE IF NOT EXISTS token_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_type_token INTEGER NOT NULL,
    email_hash TEXT NOT NULL,
    requested_at TEXT NOT NULL,

    FOREIGN KEY (id_type_token) REFERENCES type_token(id) ON DELETE RESTRICT
);

-- =========================================
-- 11. TABLE JOURNAL_ACTION
-- =========================================
CREATE TABLE IF NOT EXISTS journal_action (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER,
    action TEXT NOT NULL,
    table_cible TEXT,
    id_cible INTEGER,
    details TEXT,
    date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE SET NULL
);

-- Index pour l'écran /admin/journal (tri par date, filtres action / utilisateur)
CREATE INDEX IF NOT EXISTS idx_journal_date ON journal_action(date_action);

CREATE INDEX IF NOT EXISTS idx_journal_action ON journal_action(action, date_action);

CREATE INDEX IF NOT EXISTS idx_journal_utilisateur ON journal_action(id_utilisateur, date_action);

-- =========================================
-- 12. TABLE NOTIFICATION
-- =========================================
CREATE TABLE IF NOT EXISTS notification (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL,
    message TEXT NOT NULL,
    lien TEXT,
    lu INTEGER NOT NULL DEFAULT 0 CHECK (lu IN (0, 1)),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
);

-- =========================================
-- 13. VUE : LIVRES
-- =========================================
DROP VIEW IF EXISTS v_livres;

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
-- 14. VUE : PRETS
-- =========================================
DROP VIEW IF EXISTS v_prets;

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


