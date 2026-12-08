-- =====================================
-- PRÊTS EN COURS (2)
-- =====================================
INSERT INTO
    pret (
        id_livre,
        id_utilisateur,
        id_bibliothecaire,
        date_pret,
        date_retour_prevue,
        id_statut
    )
VALUES
    (
        1,
        3,
        2,
        date('now', '-3 days'),
        date('now', '+11 days'),
        1
    ),
    (
        2,
        4,
        2,
        date('now', '-5 days'),
        date('now', '+9 days'),
        1
    );

-- =====================================
-- PRÊTS EN RETARD (3)
-- =====================================
INSERT INTO
    pret (
        id_livre,
        id_utilisateur,
        id_bibliothecaire,
        date_pret,
        date_retour_prevue,
        id_statut
    )
VALUES
    (
        3,
        5,
        2,
        date('now', '-25 days'),
        date('now', '-11 days'),
        1
    ),
    (
        4,
        3,
        2,
        date('now', '-30 days'),
        date('now', '-16 days'),
        1
    ),
    (
        5,
        4,
        2,
        date('now', '-20 days'),
        date('now', '-6 days'),
        1
    );

-- =====================================
-- PRÊTS RENDUS (5)
-- =====================================
INSERT INTO
    pret (
        id_livre,
        id_utilisateur,
        id_bibliothecaire,
        date_pret,
        date_retour_prevue,
        id_statut
    )
VALUES
    (
        1,
        5,
        2,
        date('now', '-2 months'),
        date('now', '-1 month'),
        2
    ),
    (
        2,
        3,
        2,
        date('now', '-3 months'),
        date('now', '-2 months'),
        2
    ),
    (
        3,
        4,
        2,
        date('now', '-4 months'),
        date('now', '-3 months'),
        2
    ),
    (
        4,
        5,
        2,
        date('now', '-5 months'),
        date('now', '-4 months'),
        2
    ),
    (
        5,
        3,
        2,
        date('now', '-6 months'),
        date('now', '-5 months'),
        2
    );

-- =====================================
-- PRÊT ANNULÉ (1)
-- =====================================
INSERT INTO
    pret (
        id_livre,
        id_utilisateur,
        id_bibliothecaire,
        date_pret,
        date_retour_prevue,
        id_statut
    )
VALUES
    (
        2,
        4,
        2,
        date('now', '-1 month'),
        date('now', '-14 days'),
        3
    );