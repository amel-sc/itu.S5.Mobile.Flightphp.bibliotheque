<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Utilisateur;
use App\Utils\Auth;
use PDO;
use PHPUnit\Framework\TestCase;

class AuthTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $_SESSION = [];

        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec('CREATE TABLE utilisateur (
            id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, email TEXT,
            id_role INTEGER, deleted_at TEXT DEFAULT NULL
        )');
        $this->db->exec("INSERT INTO role VALUES (1, 'admin'), (2, 'bibliothecaire'), (3, 'adherent')");
        $this->db->exec("INSERT INTO utilisateur VALUES
            (1, 'Rakoto', 'Admin', 'admin@test.mg', 1, NULL),
            (2, 'Rabe', 'Jean', 'jean@test.mg', 2, NULL),
            (3, 'Rakoto', 'Marie', 'marie@test.mg', 3, NULL),
            (4, 'Supprime', 'Compte', 'old@test.mg', 3, '2026-01-01')");
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    private function auth(): Auth
    {
        return new Auth(new Utilisateur($this->db));
    }

    public function testVisiteurSansSession(): void
    {
        $auth = $this->auth();

        $this->assertFalse($auth->estConnecte());
        $this->assertNull($auth->utilisateur());
        $this->assertSame(0, $auth->id());
        $this->assertSame('visiteur', $auth->role());
        $this->assertFalse($auth->peutGerer());
    }

    public function testAdherentConnecte(): void
    {
        $_SESSION['id_user'] = 3;
        $auth = $this->auth();

        $this->assertTrue($auth->estConnecte());
        $this->assertSame(3, $auth->id());
        $this->assertSame('adherent', $auth->role());
        $this->assertTrue($auth->aUnRole(['adherent']));
        $this->assertFalse($auth->peutGerer());
    }

    public function testBibliothecaireEtAdminPeuventGerer(): void
    {
        $_SESSION['id_user'] = 2;
        $this->assertTrue($this->auth()->peutGerer());

        $_SESSION['id_user'] = 1;
        $auth = $this->auth();
        $this->assertTrue($auth->peutGerer());
        $this->assertTrue($auth->aUnRole([Auth::ROLE_ADMIN]));
    }

    public function testCompteSupprimeFermeLaSession(): void
    {
        $_SESSION['id_user'] = 4;
        $auth = $this->auth();

        $this->assertFalse($auth->estConnecte());
        $this->assertSame('visiteur', $auth->role());
        $this->assertArrayNotHasKey('id_user', $_SESSION);
    }

    public function testConnecterPuisDeconnecter(): void
    {
        $auth = $this->auth();

        $auth->connecter(['id' => 2]);
        $this->assertSame(2, $_SESSION['id_user']);
        $this->assertSame('bibliothecaire', $auth->role());

        $auth->deconnecter();
        $this->assertSame([], $_SESSION);
        $this->assertFalse($auth->estConnecte());
    }
}
