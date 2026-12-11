<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Livre;
use App\Model\Utilisateur;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Corbeille, étape 2 : règle appliquée aux prêts d'un utilisateur.
 *   - mise en corbeille refusée s'il a un prêt en cours ;
 *   - mise en corbeille : ses prêts passent à id_utilisateur NULL (email conservé) ;
 *   - restauration : ses prêts lui sont rattachés grâce à l'email.
 */
class UtilisateurCorbeilleTest extends TestCase
{
    private const MARIE = 7;
    private const PAUL = 8;

    private PDO $db;
    private Utilisateur $utilisateurs;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->db->exec('CREATE TABLE statut_pret (id INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec("INSERT INTO statut_pret VALUES (1, 'en_cours'), (2, 'rendu'), (3, 'annule')");
        $this->db->exec('CREATE TABLE utilisateur (
            id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, email TEXT UNIQUE, deleted_at TEXT
        )');
        $this->db->exec("INSERT INTO utilisateur VALUES
            (7, 'Rakoto', 'Marie', 'marie@exemple.com', NULL),
            (8, 'Andria', 'Paul', 'paul@exemple.com', NULL)");
        $this->db->exec('CREATE TABLE pret (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_livre INTEGER NOT NULL,
            id_utilisateur INTEGER,
            email_emprunteur TEXT NOT NULL,
            date_pret TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            date_retour_prevue TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            id_statut INTEGER NOT NULL
        )');
        // Marie : 2 prêts terminés ; Paul : 1 prêt rendu
        $this->db->exec("INSERT INTO pret (id_livre, id_utilisateur, email_emprunteur, id_statut) VALUES
            (1, 7, 'marie@exemple.com', 2),
            (2, 7, 'marie@exemple.com', 3),
            (3, 8, 'paul@exemple.com', 2)");

        $this->utilisateurs = new Utilisateur($this->db);
    }

    /**
     * @return list<int|null> id_utilisateur des prêts, dans l'ordre
     */
    private function emprunteurs(): array
    {
        $stmt = $this->db->query('SELECT id_utilisateur FROM pret ORDER BY id');
        $this->assertNotFalse($stmt);

        return array_map(
            static fn ($id) => $id === null ? null : (int) $id,
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    private function estDansLaCorbeille(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT deleted_at IS NOT NULL FROM utilisateur WHERE id = ?');
        $stmt->execute([$id]);

        return (bool) $stmt->fetchColumn();
    }

    public function testMiseEnCorbeilleDetacheSesPretsEtGardeLEmail(): void
    {
        $resultat = $this->utilisateurs->mettreEnCorbeille(self::MARIE);

        $this->assertTrue($resultat['succes']);
        $this->assertSame(2, $resultat['prets']);
        $this->assertTrue($this->estDansLaCorbeille(self::MARIE));

        // Prêts de Marie détachés, celui de Paul intact
        $this->assertSame([null, null, self::PAUL], $this->emprunteurs());

        $stmt = $this->db->query('SELECT email_emprunteur FROM pret WHERE id_utilisateur IS NULL');
        $this->assertNotFalse($stmt);
        $this->assertSame(['marie@exemple.com', 'marie@exemple.com'], $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function testMiseEnCorbeilleRefuseeAvecUnPretEnCours(): void
    {
        $this->db->exec("INSERT INTO pret (id_livre, id_utilisateur, email_emprunteur, id_statut)
            VALUES (4, 7, 'marie@exemple.com', 1)");

        $resultat = $this->utilisateurs->mettreEnCorbeille(self::MARIE);

        $this->assertFalse($resultat['succes']);
        $this->assertStringContainsString('1 prêt(s) en cours', $resultat['message']);

        // Rien n'a changé
        $this->assertFalse($this->estDansLaCorbeille(self::MARIE));
        $this->assertSame([self::MARIE, self::MARIE, self::PAUL, self::MARIE], $this->emprunteurs());
    }

    public function testMiseEnCorbeilleDUnUtilisateurDejaSupprime(): void
    {
        $this->utilisateurs->mettreEnCorbeille(self::MARIE);

        $this->assertFalse($this->utilisateurs->mettreEnCorbeille(self::MARIE)['succes']);
        $this->assertFalse($this->utilisateurs->mettreEnCorbeille(999)['succes']);
    }

    public function testRestaurationRattacheSesPretsGraceALEmail(): void
    {
        $this->utilisateurs->mettreEnCorbeille(self::MARIE);
        $this->utilisateurs->mettreEnCorbeille(self::PAUL);

        $resultat = $this->utilisateurs->restaurer(self::MARIE);

        $this->assertTrue($resultat['succes']);
        $this->assertSame(2, $resultat['prets']);
        $this->assertStringContainsString('2 prêt(s) rattaché(s)', $resultat['message']);
        $this->assertFalse($this->estDansLaCorbeille(self::MARIE));

        // Seuls les prêts de Marie lui reviennent ; Paul reste dans la corbeille
        $this->assertSame([self::MARIE, self::MARIE, null], $this->emprunteurs());
    }

    public function testRestaurationDUnUtilisateurPasDansLaCorbeille(): void
    {
        $resultat = $this->utilisateurs->restaurer(self::MARIE);

        $this->assertFalse($resultat['succes']);
        $this->assertSame([self::MARIE, self::MARIE, self::PAUL], $this->emprunteurs());
    }

    public function testLHistoriqueDuLivreGardeLesPretsDetaches(): void
    {
        $this->db->exec('CREATE TABLE livre (id INTEGER PRIMARY KEY)');
        $this->utilisateurs->mettreEnCorbeille(self::MARIE);

        $historique = (new Livre($this->db))->historiquePrets(1);

        $this->assertCount(1, $historique);
        $this->assertNull($historique[0]['nom_adherent']);
        $this->assertSame('marie@exemple.com', $historique[0]['email_emprunteur']);
    }
}
