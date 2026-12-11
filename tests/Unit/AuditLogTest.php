<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AuditLog;
use PDO;
use PHPUnit\Framework\TestCase;

class AuditLogTest extends TestCase
{
    private PDO $db;
    private AuditLog $journal;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        // Même structure que database/schema.sql (sans la clé étrangère)
        $this->db->exec('CREATE TABLE journal_action (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_utilisateur INTEGER,
            action TEXT NOT NULL,
            table_cible TEXT,
            id_cible INTEGER,
            details TEXT,
            date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )');

        $this->journal = new AuditLog($this->db);
    }

    /**
     * @return array<string, mixed>
     */
    private function derniereLigne(): array
    {
        $ligne = $this->db->query('SELECT * FROM journal_action ORDER BY id DESC LIMIT 1');
        $this->assertNotFalse($ligne);

        $resultat = $ligne->fetch();
        $this->assertIsArray($resultat);

        return $resultat;
    }

    public function testEnregistreUneAction(): void
    {
        $this->assertTrue($this->journal->enregistrer(
            AuditLog::SUPPRESSION,
            2,
            'livre',
            15,
            ['type' => AuditLog::SUPPRESSION_LOGIQUE, 'titre' => 'Le Petit Prince']
        ));

        $ligne = $this->derniereLigne();

        $this->assertSame(2, (int) $ligne['id_utilisateur']);
        $this->assertSame('suppression', $ligne['action']);
        $this->assertSame('livre', $ligne['table_cible']);
        $this->assertSame(15, (int) $ligne['id_cible']);
        $this->assertSame('{"type":"logique","titre":"Le Petit Prince"}', $ligne['details']);
        $this->assertNotEmpty($ligne['date_action']);
    }

    public function testVisiteurEtSansDetailsDonnentNull(): void
    {
        $this->journal->enregistrer(AuditLog::CONNEXION_ECHEC, null);
        $ligne = $this->derniereLigne();

        $this->assertNull($ligne['id_utilisateur']);
        $this->assertNull($ligne['details']);

        // Un identifiant 0 (visiteur pour Auth::id()) n'est pas un utilisateur
        $this->journal->enregistrer(AuditLog::DECONNEXION, 0);
        $this->assertNull($this->derniereLigne()['id_utilisateur']);
    }

    public function testAucuneDonneeSensibleNEstEcrite(): void
    {
        $this->journal->enregistrer(AuditLog::CONNEXION_ECHEC, null, 'utilisateur', null, [
            'email' => 'jeanne@exemple.com',
            'mdp' => 'secret123',
            'oldMdp' => 'ancien',
            'newMdp' => 'nouveau',
            'password' => 'x',
            'jeton' => 'abc',
            'token_hash' => 'def',
            'csrf_token' => 'ghi',
            'formulaire' => ['nom' => 'Rakoto', 'MDP' => 'cache'],
        ]);

        $details = (string) $this->derniereLigne()['details'];

        $this->assertSame('{"email":"jeanne@exemple.com","formulaire":{"nom":"Rakoto"}}', $details);

        foreach (['secret123', 'ancien', 'nouveau', 'abc', 'def', 'ghi', 'cache'] as $valeurSensible) {
            $this->assertStringNotContainsString($valeurSensible, $details);
        }
    }

    public function testLesTextesTropLongsSontRaccourcis(): void
    {
        $propre = $this->journal->nettoyer(['resume' => str_repeat('a', 1000)]);

        $this->assertIsString($propre['resume']);
        $this->assertSame(256, mb_strlen($propre['resume']));
    }

    public function testUneErreurDeBaseNeBloquePasLAction(): void
    {
        $this->db->exec('DROP TABLE journal_action');

        // Pas d'exception : l'action de l'utilisateur continue
        $ancien = ini_set('error_log', '/dev/null');
        $resultat = $this->journal->enregistrer(AuditLog::CONNEXION, 1);
        ini_set('error_log', (string) $ancien);

        $this->assertFalse($resultat);
    }

    /**
     * Journal de test : deux utilisateurs, cinq actions sur trois jours (UTC).
     */
    private function remplirJournal(): void
    {
        $this->db->exec('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, email TEXT)');
        $this->db->exec("INSERT INTO utilisateur VALUES
            (1, 'Admin', 'Alice', 'alice@exemple.com'),
            (2, 'Biblio', 'Bob', 'bob@exemple.com'),
            (3, 'Jamais', 'Personne', 'personne@exemple.com')");
        $this->db->exec("INSERT INTO journal_action (id_utilisateur, action, table_cible, id_cible, details, date_action) VALUES
            (NULL, 'connexion_echec', 'utilisateur', NULL, '{\"email\":\"x@y.z\"}', '2026-12-09 23:59:59'),
            (1, 'connexion', 'utilisateur', 1, NULL, '2026-12-10 08:00:00'),
            (2, 'creation', 'livre', 5, NULL, '2026-12-10 09:00:00'),
            (2, 'suppression', 'livre', 5, NULL, '2026-12-11 10:00:00'),
            (1, 'deconnexion', 'utilisateur', 1, NULL, '2026-12-11 18:00:00')");
    }

    public function testRechercheSansFiltrePlusRecentEnPremierAvecAuteur(): void
    {
        $this->remplirJournal();

        $lignes = $this->journal->rechercher();

        $this->assertSame(5, $this->journal->compter());
        $this->assertSame(['deconnexion', 'suppression', 'creation', 'connexion', 'connexion_echec'], array_column($lignes, 'action'));
        $this->assertSame('alice@exemple.com', $lignes[0]['email_utilisateur']);
        $this->assertNull($lignes[4]['email_utilisateur']);
    }

    public function testFiltresParActionEtParUtilisateur(): void
    {
        $this->remplirJournal();

        $this->assertSame(1, $this->journal->compter(['action' => 'suppression']));
        $this->assertSame(2, $this->journal->compter(['id_utilisateur' => 2]));
        $this->assertSame(1, $this->journal->compter(['action' => 'creation', 'id_utilisateur' => 2]));
        $this->assertSame(0, $this->journal->compter(['action' => 'creation', 'id_utilisateur' => 1]));
    }

    public function testFiltreParDateInclutLeJourEntier(): void
    {
        $this->remplirJournal();

        // Fuseau UTC (celui de l'application) : le 10 de 00:00:00 à 23:59:59
        $ancien = date_default_timezone_get();
        date_default_timezone_set('UTC');

        $this->assertSame(2, $this->journal->compter(['date_debut' => '2026-12-10', 'date_fin' => '2026-12-10']));
        $this->assertSame(4, $this->journal->compter(['date_debut' => '2026-12-10']));
        $this->assertSame(3, $this->journal->compter(['date_fin' => '2026-12-10']));

        // Date invalide : filtre ignoré
        $this->assertSame(5, $this->journal->compter(['date_debut' => '2026-13-45']));

        date_default_timezone_set($ancien);
    }

    public function testFiltreParDateSuitLeFuseauDeLApplication(): void
    {
        $this->remplirJournal();

        // À Madagascar (UTC+3), le 10/12 local va du 09/12 21:00 au 10/12 21:00 en UTC
        $ancien = date_default_timezone_get();
        date_default_timezone_set('Indian/Antananarivo');

        $this->assertSame(3, $this->journal->compter(['date_debut' => '2026-12-10', 'date_fin' => '2026-12-10']));

        date_default_timezone_set($ancien);
    }

    public function testPagination(): void
    {
        $this->remplirJournal();

        $this->assertSame(['deconnexion', 'suppression'], array_column($this->journal->rechercher([], 2, 0), 'action'));
        $this->assertSame(['connexion_echec'], array_column($this->journal->rechercher([], 2, 4), 'action'));
    }

    public function testUtilisateursPresentsDansLeJournalSeulement(): void
    {
        $this->remplirJournal();

        $this->assertSame([1, 2], array_map('intval', array_column($this->journal->utilisateurs(), 'id')));
    }
}
