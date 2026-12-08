<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Pret;
use PDO;
use PHPUnit\Framework\TestCase;

class PretTest extends TestCase
{
    public function testCreerEnregistreLeBibliothecaireEtLePret(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE livre (id INTEGER PRIMARY KEY, nombre_exemplaires INTEGER, deleted_at TEXT)');
        $db->exec('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE statut_pret (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->exec('CREATE TABLE pret (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_livre INTEGER NOT NULL,
            id_utilisateur INTEGER NOT NULL,
            id_bibliothecaire INTEGER,
            date_retour_prevue TEXT NOT NULL,
            id_statut INTEGER NOT NULL
        )');
        $db->exec("INSERT INTO livre (id, nombre_exemplaires) VALUES (10, 2)");
        $db->exec("INSERT INTO utilisateur (id) VALUES (3), (7)");
        $db->exec("INSERT INTO statut_pret (id, nom) VALUES (1, 'en_cours')");

        $resultat = (new Pret($db))->creer(10, 3, 7);

        self::assertTrue($resultat['succes']);
        $statement = $db->query('SELECT id_livre, id_utilisateur, id_bibliothecaire FROM pret');
        self::assertInstanceOf(\PDOStatement::class, $statement);
        self::assertSame(
            ['id_livre' => 10, 'id_utilisateur' => 3, 'id_bibliothecaire' => 7],
            $statement->fetch(PDO::FETCH_ASSOC)
        );
    }

    public function testRetournerMarqueLePretRenduEtRefuseUnSecondRetour(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE pret (
            id INTEGER PRIMARY KEY,
            id_statut INTEGER NOT NULL
        )');
        $db->exec('CREATE TABLE statut_pret (
            id INTEGER PRIMARY KEY,
            nom TEXT NOT NULL
        )');
        $db->exec("INSERT INTO statut_pret (id, nom) VALUES (1, 'en_cours'), (2, 'rendu')");
        $db->exec('INSERT INTO pret (id, id_statut) VALUES (12, 1)');

        $pret = new Pret($db);

        self::assertTrue($pret->retourner(12));
        self::assertFalse($pret->retourner(12));
        $statement = $db->query('SELECT s.nom FROM pret p INNER JOIN statut_pret s ON s.id = p.id_statut WHERE p.id = 12');
        self::assertInstanceOf(\PDOStatement::class, $statement);
        self::assertSame('rendu', $statement->fetchColumn());
    }
}
