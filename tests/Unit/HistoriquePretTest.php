<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\HistoriquePret;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Étape 2 de l'historique des prêts : écrire et lire l'historique.
 */
class HistoriquePretTest extends TestCase
{
    private const EN_COURS = 1;
    private const RENDU = 2;
    private const ANNULE = 3;

    private PDO $db;
    private HistoriquePret $historique;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->db->exec('CREATE TABLE statut_pret (id INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec("INSERT INTO statut_pret VALUES (1, 'en_cours'), (2, 'rendu'), (3, 'annule')");
        $this->db->exec('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT)');
        $this->db->exec("INSERT INTO utilisateur VALUES (4, 'Biblio', 'Bob')");
        $this->db->exec('CREATE TABLE pret (id INTEGER PRIMARY KEY, id_statut INTEGER)');
        $this->db->exec('INSERT INTO pret VALUES (10, 1), (11, 1)');

        // La vraie table, créée par la migration de l'étape 1
        $migration = file_get_contents(__DIR__ . '/../../migrations/202612110002_historique_pret.sql');
        $this->assertIsString($migration);
        $this->db->exec($migration);

        $this->historique = new HistoriquePret($this->db);
    }

    public function testCreationDuPretSansAncienStatut(): void
    {
        $id = $this->historique->enregistrer(10, null, self::EN_COURS, 4);

        $this->assertGreaterThan(0, $id);

        $lignes = $this->historique->listerParPret(10);

        $this->assertCount(1, $lignes);
        $this->assertNull($lignes[0]['ancien_statut']);
        $this->assertSame('en_cours', $lignes[0]['nouveau_statut']);
        $this->assertSame('Bob', $lignes[0]['prenom_utilisateur']);
        $this->assertSame('Biblio', $lignes[0]['nom_utilisateur']);
        $this->assertNotEmpty($lignes[0]['date_changement']);
    }

    public function testHistoriqueChronologiqueDuPlusAncienAuPlusRecent(): void
    {
        // Lignes écrites dans le désordre, dates explicites
        $this->db->exec("INSERT INTO historique_pret (id_pret, id_ancien_statut, id_nouveau_statut, date_changement) VALUES
            (10, 1, 2, '2026-12-11 09:00:00'),
            (10, NULL, 1, '2026-12-01 08:00:00')");

        $lignes = $this->historique->listerParPret(10);

        $this->assertSame(['en_cours', 'rendu'], array_column($lignes, 'nouveau_statut'));
        $this->assertSame([null, 'en_cours'], array_column($lignes, 'ancien_statut'));
    }

    public function testMemeSecondeOrdreDEnregistrement(): void
    {
        // Création et changement dans la même seconde : l'ordre d'écriture fait foi
        $this->historique->enregistrer(10, null, self::EN_COURS, 4);
        $this->historique->enregistrer(10, self::EN_COURS, self::ANNULE, 4);

        $this->assertSame(['en_cours', 'annule'], array_column($this->historique->listerParPret(10), 'nouveau_statut'));
    }

    public function testSeulementLHistoriqueDuPretDemande(): void
    {
        $this->historique->enregistrer(10, null, self::EN_COURS, 4);
        $this->historique->enregistrer(11, null, self::EN_COURS, 4);
        $this->historique->enregistrer(11, self::EN_COURS, self::RENDU, 4);

        $this->assertCount(1, $this->historique->listerParPret(10));
        $this->assertCount(2, $this->historique->listerParPret(11));
        $this->assertSame([], $this->historique->listerParPret(99));
    }

    public function testAuteurInconnuOuSupprime(): void
    {
        $this->historique->enregistrer(10, null, self::EN_COURS, 0);
        $this->historique->enregistrer(10, self::EN_COURS, self::RENDU, 4);
        $this->db->exec('DELETE FROM utilisateur WHERE id = 4');

        $lignes = $this->historique->listerParPret(10);

        // 0 -> NULL ; utilisateur supprimé : la ligne reste, sans nom
        $this->assertNull($lignes[0]['id_utilisateur']);
        $this->assertCount(2, $lignes);
        $this->assertNull($lignes[1]['nom_utilisateur']);
    }

    public function testChangementVersLeMemeStatutRefuse(): void
    {
        $this->expectException(PDOException::class);

        $this->historique->enregistrer(10, self::EN_COURS, self::EN_COURS, 4);
    }

    public function testEchecDeLHistoriqueAnnuleLeChangementDeStatut(): void
    {
        // Ce que fera l'étape 4 : statut et historique dans la même transaction
        $this->db->beginTransaction();

        try {
            $this->db->exec('UPDATE pret SET id_statut = 2 WHERE id = 10');
            $this->historique->enregistrer(10, self::RENDU, self::RENDU, 4); // invalide
            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
        }

        $statut = $this->db->query('SELECT id_statut FROM pret WHERE id = 10');
        $this->assertNotFalse($statut);
        $this->assertSame(self::EN_COURS, (int) $statut->fetchColumn());
        $this->assertSame([], $this->historique->listerParPret(10));
    }
}
