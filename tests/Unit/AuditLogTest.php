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
}
