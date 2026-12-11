<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Livre;
use App\Model\Utilisateur;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Corbeille, étape 3 : fonctions des modèles (liste, restauration d'un livre,
 * suppression définitive), sur la structure réelle de database/schema.sql.
 */
class CorbeilleTest extends TestCase
{
    private PDO $db;
    private Livre $livres;
    private Utilisateur $utilisateurs;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $schema = file_get_contents(__DIR__ . '/../../database/schema.sql');
        $this->assertNotFalse($schema);
        $this->db->exec($schema);

        $this->db->exec("INSERT INTO role (id, nom) VALUES (1, 'admin'), (2, 'bibliothecaire'), (3, 'adherent')");
        $this->db->exec("INSERT INTO langue (id, code, nom) VALUES (1, 'fr', 'Français')");
        $this->db->exec("INSERT INTO statut_pret (id, nom) VALUES (1, 'en_cours'), (2, 'rendu'), (3, 'annule')");
        $this->db->exec("INSERT INTO type_token (id, nom) VALUES (1, 'reset-password')");
        $this->db->exec("INSERT INTO auteur (id, nom, prenom) VALUES (1, 'Hugo', 'Victor')");
        $this->db->exec("INSERT INTO genre (id, nom) VALUES (1, 'Roman')");

        // 2 : bibliothécaire ; 3 : Marie (corbeille) ; 4 : Paul (actif) ; 5 : ancien bibliothécaire (corbeille)
        $this->db->exec("INSERT INTO utilisateur (id, nom, prenom, email, mdp, id_role, deleted_at) VALUES
            (2, 'Rabe', 'Jean', 'jean@exemple.com', 'x', 2, NULL),
            (3, 'Rakoto', 'Marie', 'marie@exemple.com', 'x', 3, '2026-12-10 08:00:00'),
            (4, 'Andria', 'Paul', 'paul@exemple.com', 'x', 3, NULL),
            (5, 'Rasoa', 'Lova', 'lova@exemple.com', 'x', 2, '2026-12-11 08:00:00')");

        // 1 : livre actif ; 2 : corbeille avec un prêt ; 3 : corbeille sans prêt
        $this->db->exec("INSERT INTO livre (id, isbn, titre, id_auteur, id_genre, deleted_at) VALUES
            (1, '111', 'Les Misérables', 1, 1, NULL),
            (2, '222', 'Notre-Dame de Paris', 1, 1, '2026-12-09 08:00:00'),
            (3, '333', 'Quatrevingt-treize', 1, 1, '2026-12-11 09:00:00')");

        // Prêt 1 : Marie (détachée, email conservé), enregistré par Lova
        // Prêt 2 : Paul, enregistré par Lova
        $this->db->exec("INSERT INTO pret (id, id_livre, id_utilisateur, email_emprunteur, id_bibliothecaire,
                date_retour_prevue, id_statut) VALUES
            (1, 2, NULL, 'marie@exemple.com', 5, '2026-12-01', 2),
            (2, 1, 4, 'paul@exemple.com', 5, '2026-12-20', 1)");
        $this->db->exec('INSERT INTO historique_pret (id_pret, id_ancien_statut, id_nouveau_statut, id_utilisateur)
            VALUES (1, NULL, 1, 5), (1, 1, 2, 5), (2, NULL, 1, 5)');
        $this->db->exec("INSERT INTO journal_action (id_utilisateur, action) VALUES (5, 'connexion'), (3, 'connexion')");
        $this->db->exec("INSERT INTO token (id_utilisateur, id_type, token_hash, expire_le) VALUES (3, 1, 'h', '2027-01-01')");
        $this->db->exec("INSERT INTO notification (id_utilisateur, message) VALUES (3, 'Retour prévu')");

        $this->livres = new Livre($this->db);
        $this->utilisateurs = new Utilisateur($this->db);
    }

    private function compter(string $sql): int
    {
        $stmt = $this->db->query($sql);
        $this->assertNotFalse($stmt);

        return (int) $stmt->fetchColumn();
    }

    // ---------- Liste ----------

    public function testListeDesLivresSupprimesAvecLeNombreDePrets(): void
    {
        $livres = $this->livres->listerCorbeille();

        // Seulement les livres supprimés, le dernier supprimé en premier
        $this->assertSame([3, 2], array_map(static fn ($l) => (int) $l['id'], $livres));
        $this->assertSame(0, (int) $livres[0]['nb_prets']);
        $this->assertSame(1, (int) $livres[1]['nb_prets']);
        $this->assertSame('Hugo', $livres[0]['nom_auteur']);
    }

    public function testListeDesUtilisateursSupprimesAvecLeursPretsDetaches(): void
    {
        $utilisateurs = $this->utilisateurs->listerCorbeille();

        $this->assertSame([5, 3], array_map(static fn ($u) => (int) $u['id'], $utilisateurs));
        $this->assertSame('bibliothecaire', $utilisateurs[0]['role']);
        $this->assertSame(0, (int) $utilisateurs[0]['nb_prets']);
        $this->assertSame(1, (int) $utilisateurs[1]['nb_prets']);
    }

    // ---------- Restauration d'un livre ----------

    public function testRestaurationDUnLivre(): void
    {
        $resultat = $this->livres->restaurer(2);

        $this->assertTrue($resultat['succes']);
        $this->assertNotNull($this->livres->trouver(2));
        $this->assertNull($this->livres->trouverDansCorbeille(2));
        // Son prêt pointe toujours vers lui
        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM pret WHERE id_livre = 2'));
    }

    public function testRestaurationRefuseePourUnLivreQuiNEstPasDansLaCorbeille(): void
    {
        $this->assertFalse($this->livres->restaurer(1)['succes']);
        $this->assertFalse($this->livres->restaurer(99)['succes']);
    }

    // ---------- Suppression définitive d'un livre ----------

    public function testSuppressionDefinitiveDUnLivreSansPret(): void
    {
        $resultat = $this->livres->supprimerDefinitivement(3);

        $this->assertTrue($resultat['succes']);
        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM livre WHERE id = 3'));
    }

    public function testSuppressionDefinitiveRefuseePourUnLivreAvecDesPrets(): void
    {
        $resultat = $this->livres->supprimerDefinitivement(2);

        $this->assertFalse($resultat['succes']);
        $this->assertStringContainsString('1 prêt(s)', $resultat['message']);
        // Le livre reste dans la corbeille
        $this->assertNotNull($this->livres->trouverDansCorbeille(2));
    }

    public function testSuppressionDefinitiveRefuseePourUnLivreHorsCorbeille(): void
    {
        $this->assertFalse($this->livres->supprimerDefinitivement(1)['succes']);
        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM livre WHERE id = 1'));
    }

    // ---------- Suppression définitive d'un utilisateur ----------

    public function testSuppressionDefinitiveGardeSesPretsAvecSonEmail(): void
    {
        $resultat = $this->utilisateurs->supprimerDefinitivement(3);

        $this->assertTrue($resultat['succes']);
        $this->assertSame(1, $resultat['prets']);
        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM utilisateur WHERE id = 3'));
        // Son prêt reste, sans lui, avec son email
        $this->assertSame(1, $this->compter(
            "SELECT COUNT(*) FROM pret WHERE id = 1 AND id_utilisateur IS NULL AND email_emprunteur = 'marie@exemple.com'"
        ));
        // Tokens et notifications supprimés, journal conservé sans lui
        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM token WHERE id_utilisateur = 3'));
        $this->assertSame(0, $this->compter('SELECT COUNT(*) FROM notification WHERE id_utilisateur = 3'));
        $this->assertSame(2, $this->compter('SELECT COUNT(*) FROM journal_action'));
    }

    public function testSuppressionDefinitiveDUnBibliothecaireGardeLesPretsQuIlAEnregistres(): void
    {
        $resultat = $this->utilisateurs->supprimerDefinitivement(5);

        $this->assertTrue($resultat['succes']);
        $this->assertSame(2, $this->compter('SELECT COUNT(*) FROM pret WHERE id_bibliothecaire IS NULL'));
        $this->assertSame(3, $this->compter('SELECT COUNT(*) FROM historique_pret WHERE id_utilisateur IS NULL'));
        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM journal_action WHERE id_utilisateur IS NULL'));
        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM pret WHERE id = 2 AND id_utilisateur = 4'));
    }

    public function testSuppressionDefinitiveRefuseePourUnUtilisateurHorsCorbeille(): void
    {
        $resultat = $this->utilisateurs->supprimerDefinitivement(4);

        $this->assertFalse($resultat['succes']);
        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM utilisateur WHERE id = 4'));
        $this->assertSame(1, $this->compter('SELECT COUNT(*) FROM pret WHERE id = 2 AND id_utilisateur = 4'));
    }
}
