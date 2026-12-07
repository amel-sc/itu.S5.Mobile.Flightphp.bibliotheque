INSERT INTO role (nom)
SELECT 'visiteur'
WHERE NOT EXISTS (
    SELECT 1 FROM role WHERE nom = 'visiteur'
);