<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Pret;
use PDO;
use PHPUnit\Framework\TestCase;

class PretTest extends TestCase
{
    private Pret $pret;

    protected function setUp(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Table minimale qui imite la vue v_prets (statut stocké "en_cours" en base)
        $db->exec('CREATE TABLE v_prets (
            id INTEGER PRIMARY KEY,
            titre_livre TEXT,
            nom_adherent TEXT,
            prenom_adherent TEXT,
            date_pret TEXT,
            date_retour_prevue TEXT,
            statut TEXT
        )');
        $db->exec("INSERT INTO v_prets VALUES
            (1, 'Livre A', 'Rakoto', 'Marie', '2026-12-01', '2099-12-15', 'en_cours'),
            (2, 'Livre B', 'Andria', 'Paul', '2026-12-02', '2099-12-16', 'en_cours'),
            (3, 'Livre C', 'Rabe', 'Lala', '2026-11-01', '2026-11-15', 'rendu')");

        $this->pret = new Pret($db);
    }

    public function testFiltreEnCoursTrouveLesStatutsAvecUnderscore(): void
    {
        $this->assertSame(2, $this->pret->compter('', 'en cours'));
        $this->assertCount(2, $this->pret->rechercher('', 'en cours'));
    }

    public function testFiltreRendu(): void
    {
        $this->assertSame(1, $this->pret->compter('', 'rendu'));
    }

    public function testSansFiltreRetourneTout(): void
    {
        $this->assertSame(3, $this->pret->compter());
    }

    public function testRechercheParNomCompletAdherent(): void
    {
        $this->assertSame(1, $this->pret->compter('Marie Rakoto'));
        $this->assertCount(1, $this->pret->rechercher('Marie Rakoto'));
    }

    public function testSuggestionsContiennentTitresEtNomsCompletsSansDoublon(): void
    {
        $this->pret = $this->pretAvecDoublon();

        $this->assertSame(
            ['Livre A', 'Livre B', 'Marie Rakoto', 'Paul Andria'],
            $this->pret->suggestionsRecherche()
        );
    }

    public function testAdherentNeVoitQueSesPrets(): void
    {
        $this->pret = $this->pretAvecUtilisateurs();

        $this->assertSame(2, $this->pret->compter('', '', '', '', 3));
        $this->assertCount(2, $this->pret->rechercher('', '', '', '', 'date_pret', 'DESC', 10, 0, 3));
        $this->assertSame(1, $this->pret->compter('', '', '', '', 4));
        $this->assertSame(['Livre A', 'Livre B', 'Marie Rakoto'], $this->pret->suggestionsRecherche(3));
        $this->assertSame(3, $this->pret->compter());
    }

    private function pretAvecUtilisateurs(): Pret
    {
        $db = new PDO('sqlite::memory:');
        $db->exec('CREATE TABLE v_prets (
            id INTEGER PRIMARY KEY, id_utilisateur INTEGER, titre_livre TEXT,
            nom_adherent TEXT, prenom_adherent TEXT, date_pret TEXT, date_retour_prevue TEXT, statut TEXT
        )');
        $db->exec("INSERT INTO v_prets VALUES
            (1, 3, 'Livre A', 'Rakoto', 'Marie', '2026-12-01', '2099-12-15', 'en_cours'),
            (2, 3, 'Livre B', 'Rakoto', 'Marie', '2026-12-02', '2099-12-16', 'rendu'),
            (3, 4, 'Livre C', 'Andria', 'Paul', '2026-12-03', '2099-12-17', 'en_cours')");

        return new Pret($db);
    }

    private function pretAvecDoublon(): Pret
    {
        $db = new PDO('sqlite::memory:');
        $db->exec('CREATE TABLE v_prets (titre_livre TEXT, nom_adherent TEXT, prenom_adherent TEXT)');
        $db->exec("INSERT INTO v_prets VALUES
            ('Livre A', 'Rakoto', 'Marie'),
            ('Livre A', 'Rakoto', 'Marie'),
            ('Livre B', 'Andria', 'Paul')");

        return new Pret($db);
    }
}
