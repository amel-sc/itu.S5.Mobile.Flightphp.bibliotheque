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
-- 25 LIVRES SUPPLEMENTAIRES POUR PAGINATION
-- =========================================
INSERT
    OR IGNORE INTO livre (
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
        '9782070360017',
        'Notre-Dame de Paris',
        1831,
        'Roman historique de Victor Hugo.',
        1,
        1,
        4
    ),
    (
        '9782070360024',
        'Les Travailleurs de la mer',
        1866,
        'Roman maritime de Victor Hugo.',
        1,
        4,
        3
    ),
    (
        '9782070360031',
        'L Homme qui rit',
        1869,
        'Roman historique et social.',
        1,
        1,
        2
    ),
    (
        '9782070360048',
        'Le Dernier Jour d un condamné',
        1829,
        'Roman sur la peine de mort.',
        1,
        4,
        3
    ),
    (
        '9782070360055',
        'Claude Gueux',
        1834,
        'Roman social sur la justice.',
        1,
        4,
        2
    ),
    (
        '9782253004226',
        'Voyage au centre de la Terre',
        1864,
        'Aventure scientifique de Jules Verne.',
        2,
        2,
        5
    ),
    (
        '9782253004233',
        'Le Tour du monde en 80 jours',
        1873,
        'Voyage autour du monde.',
        2,
        1,
        4
    ),
    (
        '9782253004240',
        'De la Terre à la Lune',
        1865,
        'Voyage imaginaire vers la Lune.',
        2,
        2,
        3
    ),
    (
        '9782253004257',
        'L Île mystérieuse',
        1874,
        'Aventure de naufragés sur une île.',
        2,
        1,
        3
    ),
    (
        '9782253004264',
        'Michel Strogoff',
        1876,
        'Aventure dans la Russie impériale.',
        2,
        1,
        2
    ),
    (
        '9782070400011',
        'Vol de nuit',
        1931,
        'Roman sur les premiers vols commerciaux.',
        3,
        1,
        3
    ),
    (
        '9782070400028',
        'Terre des hommes',
        1939,
        'Récit sur le métier d aviateur.',
        3,
        4,
        2
    ),
    (
        '9782070400035',
        'Pilote de guerre',
        1942,
        'Récit autobiographique de guerre.',
        3,
        4,
        3
    ),
    (
        '9782070400042',
        'Courrier Sud',
        1929,
        'Roman sur les pilotes de courrier.',
        3,
        1,
        2
    ),
    (
        '9782070400059',
        'Citadelle',
        1948,
        'Réflexions philosophiques.',
        3,
        5,
        2
    ),
    (
        '9780132350891',
        'The Clean Coder',
        2011,
        'Professionnalisme en programmation.',
        4,
        3,
        4
    ),
    (
        '9780134494166',
        'Clean Architecture',
        2017,
        'Principes de conception logicielle.',
        4,
        3,
        5
    ),
    (
        '9780135957059',
        'Clean Agile',
        2019,
        'Introduction aux méthodes agiles.',
        4,
        3,
        3
    ),
    (
        '9780137081073',
        'The Software Craftsman',
        2014,
        'Artisanat logiciel et qualité.',
        4,
        3,
        2
    ),
    (
        '9780134757599',
        'Agile Software Development',
        2002,
        'Principes du développement agile.',
        4,
        3,
        3
    ),
    (
        '9780451524942',
        'Animal Farm',
        1945,
        'Fable politique de George Orwell.',
        5,
        1,
        4
    ),
    (
        '9780451524959',
        'Homage to Catalonia',
        1938,
        'Récit de guerre et histoire.',
        5,
        4,
        2
    ),
    (
        '9780451524966',
        'Coming Up for Air',
        1939,
        'Roman social et politique.',
        5,
        1,
        3
    ),
    (
        '9780451524973',
        'Burmese Days',
        1934,
        'Roman sur la colonisation britannique.',
        5,
        4,
        2
    ),
    (
        '9780451524980',
        'Keep the Aspidistra Flying',
        1936,
        'Roman sur la société et l argent.',
        5,
        1,
        3
    );

-- =========================================
-- 5000 LIVRES SUPPLEMENTAIRES POUR TEST PERFORMANCE
-- =========================================
WITH RECURSIVE nombres(n) AS (
    SELECT
        1
    UNION
    ALL
    SELECT
        n + 1
    FROM
        nombres
    WHERE
        n < 5000
)
INSERT
    OR IGNORE INTO livre (
        isbn,
        titre,
        annee,
        resume,
        id_auteur,
        id_genre,
        nombre_exemplaires
    )
SELECT
    printf('979%010d', n),
    printf(
        'Livre de test %05d - %s',
        n,
        CASE
            n % 5
            WHEN 0 THEN 'Programmation PHP'
            WHEN 1 THEN 'Histoire du monde'
            WHEN 2 THEN 'Science fiction'
            WHEN 3 THEN 'Roman francais'
            ELSE 'Developpement personnel'
        END
    ),
    1950 + (n % 76),
    printf(
        'Resume du livre de test numero %d pour tester les performances de recherche.',
        n
    ),
    1 + (n % 5),
    1 + (n % 5),
    1 + (n % 10)
FROM
    nombres;

-- =====================================
-- PRÊTS EN COURS (2)
-- =====================================
-- INSERT
--     OR IGNORE INTO pret (
--         id,
--         id_livre,
--         id_utilisateur,
--         email_emprunteur,
--         id_bibliothecaire,
--         date_pret,
--         date_retour_prevue,
--         id_statut
--     )
-- VALUES
--     (
--         1,
--         1,
--         3,
--         (SELECT email FROM utilisateur WHERE id = 3),
--         2,
--         date('now', '-3 days'),
--         date('now', '+11 days'),
--         1
--     ),
--     (
--         2,
--         2,
--         4,
--         (SELECT email FROM utilisateur WHERE id = 4),
--         2,
--         date('now', '-5 days'),
--         date('now', '+9 days'),
--         1
--     );

-- -- =====================================
-- -- PRÊTS EN RETARD (3)
-- -- =====================================
-- INSERT
--     OR IGNORE INTO pret (
--         id,
--         id_livre,
--         id_utilisateur,
--         email_emprunteur,
--         id_bibliothecaire,
--         date_pret,
--         date_retour_prevue,
--         id_statut
--     )
-- VALUES
--     (
--         3,
--         3,
--         5,
--         (SELECT email FROM utilisateur WHERE id = 5),
--         2,
--         date('now', '-25 days'),
--         date('now', '-11 days'),
--         1
--     ),
--     (
--         4,
--         4,
--         3,
--         (SELECT email FROM utilisateur WHERE id = 3),
--         2,
--         date('now', '-30 days'),
--         date('now', '-16 days'),
--         1
--     ),
--     (
--         5,
--         5,
--         4,
--         (SELECT email FROM utilisateur WHERE id = 4),
--         2,
--         date('now', '-20 days'),
--         date('now', '-6 days'),
--         1
--     );

-- -- =====================================
-- -- PRÊTS RENDUS (5)
-- -- =====================================
-- INSERT
--     OR IGNORE INTO pret (
--         id,
--         id_livre,
--         id_utilisateur,
--         email_emprunteur,
--         id_bibliothecaire,
--         date_pret,
--         date_retour_prevue,
--         id_statut
--     )
-- VALUES
--     (
--         6,
--         1,
--         5,
--         (SELECT email FROM utilisateur WHERE id = 5),
--         2,
--         date('now', '-2 months'),
--         date('now', '-1 month'),
--         2
--     ),
--     (
--         7,
--         2,
--         3,
--         (SELECT email FROM utilisateur WHERE id = 3),
--         2,
--         date('now', '-3 months'),
--         date('now', '-2 months'),
--         2
--     ),
--     (
--         8,
--         3,
--         4,
--         (SELECT email FROM utilisateur WHERE id = 4),
--         2,
--         date('now', '-4 months'),
--         date('now', '-3 months'),
--         2
--     ),
--     (
--         9,
--         4,
--         5,
--         (SELECT email FROM utilisateur WHERE id = 5),
--         2,
--         date('now', '-5 months'),
--         date('now', '-4 months'),
--         2
--     ),
--     (
--         10,
--         5,
--         3,
--         (SELECT email FROM utilisateur WHERE id = 3),
--         2,
--         date('now', '-6 months'),
--         date('now', '-5 months'),
--         2
--     );

-- -- =====================================
-- -- PRÊT ANNULÉ (1)
-- -- =====================================
-- INSERT
--     OR IGNORE INTO pret (
--         id,
--         id_livre,
--         id_utilisateur,
--         email_emprunteur,
--         id_bibliothecaire,
--         date_pret,
--         date_retour_prevue,
--         id_statut
--     )
-- VALUES
--     (
--         11,
--         2,
--         4,
--         (SELECT email FROM utilisateur WHERE id = 4),
--         2,
--         date('now', '-1 month'),
--         date('now', '-14 days'),
--         3
--     );

-- -- =====================================
-- -- HISTORIQUE DES PRÊTS
-- -- Création de chaque prêt : ancien statut NULL -> en_cours (1),
-- -- par le bibliothécaire, à la date du prêt
-- -- =====================================
-- INSERT INTO
--     historique_pret (
--         id_pret,
--         id_ancien_statut,
--         id_nouveau_statut,
--         id_utilisateur,
--         date_changement
--     )
-- SELECT
--     p.id,
--     NULL,
--     1,
--     p.id_bibliothecaire,
--     p.date_pret
-- FROM
--     pret p
-- WHERE
--     NOT EXISTS (
--         SELECT
--             1
--         FROM
--             historique_pret h
--         WHERE
--             h.id_pret = p.id
--             AND h.id_ancien_statut IS NULL
--     );

-- -- Prêts terminés : en_cours (1) -> rendu (2) à la date de retour prévue,
-- -- en_cours (1) -> annule (3) le lendemain du prêt
-- INSERT INTO
--     historique_pret (
--         id_pret,
--         id_ancien_statut,
--         id_nouveau_statut,
--         id_utilisateur,
--         date_changement
--     )
-- SELECT
--     p.id,
--     1,
--     p.id_statut,
--     p.id_bibliothecaire,
--     CASE
--         p.id_statut
--         WHEN 2 THEN p.date_retour_prevue
--         ELSE date(p.date_pret, '+1 day')
--     END
-- FROM
--     pret p
-- WHERE
--     p.id_statut IN (2, 3)
--     AND NOT EXISTS (
--         SELECT
--             1
--         FROM
--             historique_pret h
--         WHERE
--             h.id_pret = p.id
--             AND h.id_nouveau_statut = p.id_statut
--     );

-- -- =====================================
-- -- TYPE TOKEN
-- =====================================
INSERT INTO type_token (nom) VALUES
('reset-password'),
('verification-email');
