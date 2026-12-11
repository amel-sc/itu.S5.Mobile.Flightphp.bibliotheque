-- =========================================
-- HISTORIQUE DES STATUTS DE PRÊT
-- Une ligne à chaque changement de statut d'un prêt :
--   création du prêt : ancien statut NULL -> en_cours
--   retour du livre  : en_cours -> rendu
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
    -- Un changement de statut change vraiment le statut
    CHECK (id_ancien_statut IS NULL OR id_ancien_statut <> id_nouveau_statut)
);

-- Historique d'un prêt dans l'ordre chronologique
CREATE INDEX IF NOT EXISTS idx_historique_pret ON historique_pret(id_pret, date_changement);
