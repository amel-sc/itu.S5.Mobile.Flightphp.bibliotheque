<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Statistique;
use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\TestCase;

class StatistiqueTest extends TestCase
{
    private Statistique $statistique;

    protected function setUp(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Tables minimales qui imitent les vues v_prets / v_livres
        $db->exec('CREATE TABLE v_prets (id INTEGER PRIMARY KEY, date_pret TEXT, date_retour_prevue TEXT, statut TEXT)');
        $db->exec("INSERT INTO v_prets (date_pret, date_retour_prevue, statut) VALUES
            ('2026-12-01 10:00:00', '2099-01-01', 'en_cours'),
            ('2026-11-15 10:00:00', '2000-01-01', 'en_cours'),
            ('2026-11-02 10:00:00', '2026-11-16', 'rendu'),
            ('2025-01-10 10:00:00', '2025-01-24', 'rendu')");

        $db->exec('CREATE TABLE v_livres (id INTEGER PRIMARY KEY, deleted_at TEXT)');
        $db->exec("INSERT INTO v_livres (deleted_at) VALUES (NULL), (NULL), ('2026-01-01')");

        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->exec("INSERT INTO role VALUES (1, 'admin'), (3, 'adherent')");
        $db->exec('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, id_role INTEGER, deleted_at TEXT)');
        $db->exec("INSERT INTO utilisateur (id_role, deleted_at) VALUES (1, NULL), (3, NULL), (3, NULL), (3, '2026-01-01')");

        $this->statistique = new Statistique($db);
    }

    public function testIndicateursUtilisentLesMemesReglesQueLesListes(): void
    {
        $this->assertSame([
            'prets_en_cours' => 2,      // les deux "en_cours", retard compris
            'prets_en_retard' => 1,     // en cours + date de retour dépassée
            'livres_catalogue' => 2,    // livres non supprimés
            'adherents_actifs' => 2,    // adhérents non supprimés (pas l'admin)
        ], $this->statistique->indicateurs());
    }

    public function testPretsParMoisCompleteLesMoisVides(): void
    {
        $mois = $this->statistique->pretsParMois(3, new DateTimeImmutable('2026-12-20'));

        $this->assertSame([
            ['mois' => '2026-10', 'libelle' => 'oct. 2026', 'total' => 0],
            ['mois' => '2026-11', 'libelle' => 'nov. 2026', 'total' => 2],
            ['mois' => '2026-12', 'libelle' => 'déc. 2026', 'total' => 1],
        ], $mois);
    }

    public function testPretsParMoisSurDouzeMois(): void
    {
        $mois = $this->statistique->pretsParMois(12, new DateTimeImmutable('2026-12-20'));

        $this->assertCount(12, $mois);
        $this->assertSame('2026-01', $mois[0]['mois']);
        $this->assertSame('2026-12', $mois[11]['mois']);
        // Le prêt de janvier 2025 est hors période
        $this->assertSame(3, array_sum(array_column($mois, 'total')));
    }
}
