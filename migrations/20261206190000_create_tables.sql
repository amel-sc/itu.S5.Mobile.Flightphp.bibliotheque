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
    FOREIGN KEY (id_role) REFERENCES role(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_langue) REFERENCES langue(id) ON DELETE RESTRICT
);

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
    nb_exemplaires INTEGER NOT NULL DEFAULT 1 CHECK (nb_exemplaires >= 0),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT,
    deleted_at TEXT,
    FOREIGN KEY (id_auteur) REFERENCES auteur(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_genre) REFERENCES genre(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_livre_titre ON livre(titre);

CREATE INDEX IF NOT EXISTS idx_livre_auteur ON livre(id_auteur);

CREATE INDEX IF NOT EXISTS idx_livre_genre ON livre(id_genre);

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
    id_utilisateur INTEGER NOT NULL,
    id_bibliothecaire INTEGER NOT NULL,
    date_pret TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_retour_prevue TEXT NOT NULL,
    date_retour_effective TEXT,
    id_statut INTEGER NOT NULL,
    FOREIGN KEY (id_livre) REFERENCES livre(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_bibliothecaire) REFERENCES utilisateur(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_statut) REFERENCES statut_pret(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_pret_statut_retour ON pret(id_statut, date_retour_prevue);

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
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE
    SET
        NULL
);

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