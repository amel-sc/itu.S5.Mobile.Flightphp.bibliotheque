PRAGMA foreign_keys = ON;

-- =========================================
-- 1. ROLES
-- =========================================
INSERT
    OR IGNORE INTO role (id, nom)
VALUES
    (1, 'admin'),
    (2, 'bibliothecaire'),
    (3, 'adherent'),
    (4, 'visiteur');


-- =========================================
-- 2. LANGUES
-- =========================================
INSERT
    OR IGNORE INTO langue (id, code, nom)
VALUES
    (1, 'fr', 'Français'),
    (2, 'en', 'English'),
    (3, 'mg', 'Malagasy');

-- =========================================
-- 3. UTILISATEURS
-- Mot de passe de test : password
-- =========================================
INSERT
    OR IGNORE INTO utilisateur (
        id,
        nom,
        prenom,
        email,
        mdp,
        id_role,
        id_langue
    )
VALUES
    (
        1,
        'Rakoto',
        'Admin',
        'admin@bibliotheque.com',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        1,
        1
    ),
    (
        2,
        'Rabe',
        'Jean',
        'bibliothecaire@bibliotheque.com',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        2,
        1
    ),
    (
        3,
        'Rakoto',
        'Marie',
        'marie@gmail.com',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        3,
        1
    ),
    (
        4,
        'Andria',
        'Paul',
        'paul@gmail.com',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        3,
        2
    ),
    (
        5,
        'Rasoanaivo',
        'Lala',
        'lala@gmail.com',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        3,
        3
    );

-- =========================================
-- 4. GENRES
-- =========================================
INSERT
    OR IGNORE INTO genre (id, nom)
VALUES
    (1, 'Roman'),
    (2, 'Science-fiction'),
    (3, 'Informatique'),
    (4, 'Histoire'),
    (5, 'Développement personnel');

-- =========================================
-- 5. AUTEURS
-- =========================================
INSERT
    OR IGNORE INTO auteur (
        id,
        nom,
        prenom,
        date_naissance,
        biographie
    )
VALUES
    (
        1,
        'Hugo',
        'Victor',
        '1802-02-26',
        'Écrivain et poète français.'
    ),
    (
        2,
        'Verne',
        'Jules',
        '1828-02-08',
        'Écrivain français, connu pour ses romans d’aventure.'
    ),
    (
        3,
        'Saint-Exupéry',
        'Antoine',
        '1900-06-29',
        'Écrivain et aviateur français.'
    ),
    (
        4,
        'Martin',
        'Robert C.',
        NULL,
        'Auteur spécialisé en génie logiciel.'
    ),
    (
        5,
        'Orwell',
        'George',
        '1903-06-25',
        'Écrivain et journaliste britannique.'
    );

-- =========================================
-- 6. LIVRES
-- =========================================
INSERT
    OR IGNORE INTO livre (
        id,
        isbn,
        titre,
        annee,
        resume,
        id_auteur,
        id_genre,
        nombre_exemplaires
    )
VALUES
    (
        1,
        '9782070409228',
        'Les Misérables',
        1862,
        'Un roman historique racontant le parcours de Jean Valjean.',
        1,
        1,
        5
    ),
    (
        2,
        '9782070416813',
        'Vingt mille lieues sous les mers',
        1870,
        'Un voyage extraordinaire dans les profondeurs des océans.',
        2,
        2,
        4
    ),
    (
        3,
        '9782070612759',
        'Le Petit Prince',
        1943,
        'Un conte philosophique racontant les aventures d’un petit prince.',
        3,
        1,
        6
    ),
    (
        4,
        '9780132350884',
        'Clean Code',
        2008,
        'Un ouvrage consacré aux bonnes pratiques de programmation.',
        4,
        3,
        3
    ),
    (
        5,
        '9780451524935',
        '1984',
        1949,
        'Un roman dystopique décrivant une société totalitaire.',
        5,
        2,
        4
    );

-- =========================================
-- 7. STATUTS DES PRÊTS
-- =========================================
INSERT
    OR IGNORE INTO statut_pret (id, nom)
VALUES
    (1, 'en_cours'),
    (2, 'rendu'),
    (3, 'annule');

-- =========================================
-- 8. PRÊTS DE TEST
-- =========================================
INSERT
    OR IGNORE INTO pret (
        id,
        id_livre,
        id_utilisateur,
        id_bibliothecaire,
        date_pret,
        date_retour_prevue,
        id_statut
    )
VALUES
    (1, 1, 3, 2, '2026-12-01', '2026-12-15', 1),
    (2, 1, 4, 2, '2026-12-02', '2026-12-16', 1),
    (3, 2, 5, 2, '2026-12-03', '2026-12-17', 1),
    (4, 3, 3, 2, '2026-11-20', '2026-12-04', 2);