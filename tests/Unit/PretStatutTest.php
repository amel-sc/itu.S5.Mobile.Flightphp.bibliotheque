<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Pret;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Historique des prêts, étapes 3 et 4 :
 * transitions autorisées contrôlées côté serveur + historique automatique.
 */
class PretStatutTest extends TestCase
{
    private const BIBLIOTHECAIRE = 4;
    private const ADHERENT = 7;

    private PDO $db;
    private Pret $pret;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->db->exec('CREATE TABLE statut_pret (id INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec("INSERT INTO statut_pret VALUES (1, 'en_cours'), (2, 'rendu'), (3, 'annule')");
        $this->db->exec('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, email TEXT, deleted_at TEXT)');
        $this->db->exec("INSERT INTO utilisateur VALUES
            (4, 'Biblio', 'Bob', 'bob@exemple.com', NULL),
            (7, 'Rakoto', 'Marie', 'marie@exemple.com', NULL),
            (8, 'Supprime', 'Paul', 'paul@exemple.com', '2026-12-01 10:00:00')");
        $this->db->exec('CREATE TABLE livre (id INTEGER PRIMARY KEY, nombre_exemplaires INTEGER, deleted_at TEXT)');
        $this->db->exec('INSERT INTO livre VALUES (1, 2, NULL)');
        $this->db->exec('CREATE TABLE pret (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_livre INTEGER NOT NULL,
            id_utilisateur INTEGER,
            email_emprunteur TEXT NOT NULL,
            id_bibliothecaire INTEGER,
            date_pret TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            date_retour_prevue TEXT NOT NULL,
            id_statut INTEGER NOT NULL
        )');

        $migration = file_get_contents(__DIR__ . '/../../migrations/202612110002_historique_pret.sql');
        $this->assertIsString($migration);
        $this->db->exec($migration);

        $this->pret = new Pret($this->db);
    }

    /** Crée un prêt (en cours) par le bibliothécaire et renvoie son identifiant. */
    private function nouveauPret(): int
    {
        $resultat = $this->pret->creer(1, self::ADHERENT, self::BIBLIOTHECAIRE);
        $this->assertTrue($resultat['succes'], $resultat['message']);

        return (int) $resultat['id_pret'];
    }

    private function compter(string $table): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) FROM ' . $table);
        $this->assertNotFalse($stmt);

        return (int) $stmt->fetchColumn();
    }

    private function statut(int $idPret): string
    {
        $stmt = $this->db->prepare('SELECT s.nom FROM pret p JOIN statut_pret s ON s.id = p.id_statut WHERE p.id = ?');
        $stmt->execute([$idPret]);

        return (string) $stmt->fetchColumn();
    }

    // ---------------------------------------------------------------
    // Étape 3 : transitions autorisées
    // ---------------------------------------------------------------

    public function testTransitionsAutorisees(): void
    {
        $this->assertTrue(Pret::transitionAutorisee('en_cours', 'rendu'));
        $this->assertTrue(Pret::transitionAutorisee('en_cours', 'annule'));
        $this->assertTrue(Pret::transitionAutorisee('En cours', 'RENDU'));

        // Statuts définitifs
        $this->assertFalse(Pret::transitionAutorisee('rendu', 'en_cours'));
        $this->assertFalse(Pret::transitionAutorisee('rendu', 'annule'));
        $this->assertFalse(Pret::transitionAutorisee('annule', 'en_cours'));
        $this->assertFalse(Pret::transitionAutorisee('annule', 'rendu'));

        // Même statut, statut inconnu, "en retard" (calculé, pas un statut)
        $this->assertFalse(Pret::transitionAutorisee('en_cours', 'en_cours'));
        $this->assertFalse(Pret::transitionAutorisee('en_cours', 'perdu'));
        $this->assertFalse(Pret::transitionAutorisee('en_cours', 'en retard'));

        $this->assertSame(['rendu', 'annule'], Pret::transitionsPossibles('en cours'));
        $this->assertSame([], Pret::transitionsPossibles('rendu'));
    }

    // ---------------------------------------------------------------
    // Étape 4 : historique automatique
    // ---------------------------------------------------------------

    public function testCreationDuPretEnregistreLHistorique(): void
    {
        $idPret = $this->nouveauPret();

        $historique = $this->pret->historique($idPret);

        $this->assertCount(1, $historique);
        $this->assertNull($historique[0]['ancien_statut']);
        $this->assertSame('en_cours', $historique[0]['nouveau_statut']);
        $this->assertSame(self::BIBLIOTHECAIRE, (int) $historique[0]['id_utilisateur']);
    }

    public function testCreationRefuseeSansHistorique(): void
    {
        $this->db->exec('UPDATE livre SET deleted_at = CURRENT_TIMESTAMP WHERE id = 1');

        $resultat = $this->pret->creer(1, self::ADHERENT, self::BIBLIOTHECAIRE);

        $this->assertFalse($resultat['succes']);
        $this->assertSame(0, $this->compter('historique_pret'));
    }

    public function testRetourEnregistreLHistorique(): void
    {
        $idPret = $this->nouveauPret();

        $this->assertTrue($this->pret->retourner($idPret, self::BIBLIOTHECAIRE));

        $this->assertSame('rendu', $this->statut($idPret));
        $historique = $this->pret->historique($idPret);
        $this->assertSame(['en_cours', 'rendu'], array_column($historique, 'nouveau_statut'));
        $this->assertSame('en_cours', $historique[1]['ancien_statut']);
        $this->assertSame('Bob', $historique[1]['prenom_utilisateur']);
    }

    public function testAnnulationEnregistreLHistorique(): void
    {
        $idPret = $this->nouveauPret();

        $resultat = $this->pret->changerStatut($idPret, 'annule', self::BIBLIOTHECAIRE);

        $this->assertTrue($resultat['succes']);
        $this->assertSame('annule', $this->statut($idPret));
        $this->assertSame(['en_cours', 'annule'], array_column($this->pret->historique($idPret), 'nouveau_statut'));
    }

    public function testTransitionInterditeRefuseeSansHistorique(): void
    {
        $idPret = $this->nouveauPret();
        $this->pret->retourner($idPret, self::BIBLIOTHECAIRE);

        // rendu -> en_cours puis rendu -> annule : interdits
        $retourArriere = $this->pret->changerStatut($idPret, 'en_cours', self::BIBLIOTHECAIRE);
        $annulation = $this->pret->changerStatut($idPret, 'annule', self::BIBLIOTHECAIRE);

        $this->assertFalse($retourArriere['succes']);
        $this->assertStringContainsString('interdit', $retourArriere['message']);
        $this->assertFalse($annulation['succes']);

        // Deuxième retour du même prêt : refusé aussi
        $this->assertFalse($this->pret->retourner($idPret, self::BIBLIOTHECAIRE));

        $this->assertSame('rendu', $this->statut($idPret));
        $this->assertCount(2, $this->pret->historique($idPret));
    }

    public function testStatutInconnuEtPretIntrouvable(): void
    {
        $idPret = $this->nouveauPret();

        $this->assertFalse($this->pret->changerStatut($idPret, 'perdu', self::BIBLIOTHECAIRE)['succes']);

        $introuvable = $this->pret->changerStatut(999, 'rendu', self::BIBLIOTHECAIRE);
        $this->assertFalse($introuvable['succes']);
        $this->assertSame('Prêt introuvable.', $introuvable['message']);

        $this->assertSame('en_cours', $this->statut($idPret));
    }

    public function testSansHistoriqueLeStatutNeChangePas(): void
    {
        $idPret = $this->nouveauPret();

        // L'historique ne peut plus être écrit : le retour doit être annulé
        $this->db->exec('DROP TABLE historique_pret');

        $this->assertFalse($this->pret->retourner($idPret, self::BIBLIOTHECAIRE));
        $this->assertSame('en_cours', $this->statut($idPret));
    }

    public function testSansHistoriqueLePretNEstPasCree(): void
    {
        $this->db->exec('DROP TABLE historique_pret');

        $resultat = $this->pret->creer(1, self::ADHERENT, self::BIBLIOTHECAIRE);

        $this->assertFalse($resultat['succes']);
        $this->assertSame(0, $this->compter('pret'));
    }

    // ---------------------------------------------------------------
    // Corbeille, étape 1 : l'email de l'emprunteur est copié dans le prêt
    // ---------------------------------------------------------------

    public function testCreationCopieLEmailDeLEmprunteur(): void
    {
        $idPret = $this->nouveauPret();

        $stmt = $this->db->prepare('SELECT id_utilisateur, email_emprunteur FROM pret WHERE id = ?');
        $stmt->execute([$idPret]);

        $this->assertSame(
            ['id_utilisateur' => self::ADHERENT, 'email_emprunteur' => 'marie@exemple.com'],
            array_map(static fn ($v) => is_numeric($v) ? (int) $v : $v, (array) $stmt->fetch())
        );
    }

    public function testPasDePretPourUnAdherentInconnuOuDansLaCorbeille(): void
    {
        $inconnu = $this->pret->creer(1, 99, self::BIBLIOTHECAIRE);
        $dansLaCorbeille = $this->pret->creer(1, 8, self::BIBLIOTHECAIRE);

        $this->assertFalse($inconnu['succes']);
        $this->assertSame('Adhérent introuvable.', $inconnu['message']);
        $this->assertFalse($dansLaCorbeille['succes']);
        $this->assertSame(0, $this->compter('pret'));
    }
}
