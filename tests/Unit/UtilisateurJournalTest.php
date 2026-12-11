<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\UtilisateurController;
use App\Model\AuditLog;
use App\Model\Langue;
use App\Model\Role;
use App\Model\Utilisateur;
use App\Utils\Auth;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Étape 5 du journal : création, suppression et restauration d'utilisateurs.
 */
class UtilisateurJournalTest extends TestCase
{
    /** @var AuditLog&MockObject */
    private AuditLog $journal;

    /** @var Utilisateur&MockObject */
    private Utilisateur $utilisateurs;

    protected function setUp(): void
    {
        // Administrateur connecté : id 1
        $_SESSION = ['id_user' => 1];
        $this->journal = $this->createMock(AuditLog::class);
        $this->utilisateurs = $this->createMock(Utilisateur::class);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    /**
     * @param array<string, mixed> $donnees données POST
     */
    private function controleur(array $donnees = []): UtilisateurController
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn(new Request([
            'method' => 'POST',
            'url' => '',
            'base' => '/',
            'type' => '',
            'data' => new Collection($donnees),
            'query' => new Collection([]),
        ]));

        $auth = $this->createMock(Auth::class);
        $auth->method('id')->willReturn(1);

        $langue = $this->createMock(Langue::class);
        $langue->method('findById')->willReturn(['id' => 1, 'nom' => 'Français']);

        $role = $this->createMock(Role::class);
        $role->method('findById')->willReturn(['id' => 2, 'nom' => 'bibliothecaire']);

        return new UtilisateurController($app, $this->utilisateurs, $langue, $role, $auth, $this->journal);
    }

    /**
     * @return array<string, mixed>
     */
    private function compte(?string $supprimeLe): array
    {
        return [
            'id' => 9,
            'email' => 'paul@exemple.com',
            'nom' => 'Andria',
            'prenom' => 'Paul',
            'role' => 'adherent',
            'mdp' => 'hash-du-mot-de-passe',
            'deleted_at' => $supprimeLe,
        ];
    }

    public function testCreationParLAdminEstEnregistreeSansMotDePasse(): void
    {
        $this->utilisateurs->method('findByEmail')->willReturn(false);
        $this->utilisateurs->method('new')->willReturn(9);

        $this->journal->expects($this->once())
            ->method('enregistrer')
            ->with(AuditLog::CREATION, 1, 'utilisateur', 9, [
                'email' => 'paul@exemple.com',
                'nom' => 'Andria',
                'prenom' => 'Paul',
                'role' => 'bibliothecaire',
            ]);

        $this->controleur([
            'email' => 'paul@exemple.com',
            'nom' => 'Andria',
            'prenom' => 'Paul',
            'langue' => '1',
            'role' => '2',
            'mdp' => 'MotDePasse123',
        ])->userFormControl();
    }

    public function testCreationRefuseeNEstPasEnregistree(): void
    {
        $this->utilisateurs->expects($this->never())->method('new');
        $this->journal->expects($this->never())->method('enregistrer');

        // Mot de passe trop court
        $this->controleur([
            'email' => 'paul@exemple.com',
            'nom' => 'Andria',
            'prenom' => 'Paul',
            'langue' => '1',
            'role' => '2',
            'mdp' => 'court',
        ])->userFormControl();
    }

    public function testSuppressionLogiqueEstEnregistree(): void
    {
        $this->utilisateurs->method('findByIdDetail')->willReturn($this->compte(null));
        $this->utilisateurs->method('mettreEnCorbeille')
            ->willReturn(['succes' => true, 'message' => 'Utilisateur supprimé avec succès.', 'prets' => 2]);

        $this->journal->expects($this->once())
            ->method('enregistrer')
            ->with(AuditLog::SUPPRESSION, 1, 'utilisateur', 9, [
                'type' => AuditLog::SUPPRESSION_LOGIQUE,
                'email' => 'paul@exemple.com',
                'nom' => 'Andria',
                'prenom' => 'Paul',
                'role' => 'adherent',
                'prets_detaches' => 2,
            ]);

        $this->controleur()->userDelete('9');
    }

    public function testSuppressionRefuseeNEstPasEnregistree(): void
    {
        // Compte déjà supprimé
        $this->utilisateurs->method('findByIdDetail')->willReturn($this->compte('2026-12-01 10:00:00'));
        $this->utilisateurs->expects($this->never())->method('mettreEnCorbeille');
        $this->journal->expects($this->never())->method('enregistrer');

        $this->controleur()->userDelete('9');
    }

    public function testSuppressionRefuseeAvecPretsEnCoursAfficheLeMessage(): void
    {
        $this->utilisateurs->method('findByIdDetail')->willReturn($this->compte(null));
        $this->utilisateurs->method('mettreEnCorbeille')->willReturn([
            'succes' => false,
            'message' => 'Impossible de supprimer cet utilisateur : il a 1 prêt(s) en cours.',
            'prets' => 0,
        ]);
        $this->journal->expects($this->never())->method('enregistrer');

        $this->controleur()->userDelete('9');

        $this->assertSame(
            'Impossible de supprimer cet utilisateur : il a 1 prêt(s) en cours.',
            $_SESSION['flash']['erreur'] ?? null
        );
    }

    public function testLAdminNePeutPasSeSupprimerNiEtreJournalise(): void
    {
        $this->utilisateurs->expects($this->never())->method('mettreEnCorbeille');
        $this->journal->expects($this->never())->method('enregistrer');

        $this->controleur()->userDelete('1');
    }

    public function testRestaurationEstEnregistree(): void
    {
        $this->utilisateurs->method('findByIdDetail')->willReturn($this->compte('2026-12-01 10:00:00'));
        $this->utilisateurs->method('restaurer')
            ->willReturn(['succes' => true, 'message' => 'Utilisateur restauré avec succès (2 prêt(s) rattaché(s)).', 'prets' => 2]);

        $this->journal->expects($this->once())
            ->method('enregistrer')
            ->with(AuditLog::RESTAURATION, 1, 'utilisateur', 9, [
                'email' => 'paul@exemple.com',
                'nom' => 'Andria',
                'prenom' => 'Paul',
                'prets_rattaches' => 2,
            ]);

        $this->controleur()->userRestore('9');
    }

    public function testNewRenvoieLIdentifiantDuNouvelUtilisateur(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE utilisateur (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT, prenom TEXT, email TEXT, mdp TEXT, id_role INTEGER, id_langue INTEGER
        )');
        $db->exec("INSERT INTO utilisateur (email) VALUES ('premier@exemple.com')");

        $id = (new Utilisateur($db))->new([
            'nom' => 'Andria',
            'prenom' => 'Paul',
            'email' => 'paul@exemple.com',
            'mdp' => 'MotDePasse123',
            'id_role' => 3,
            'id_langue' => 1,
        ]);

        $this->assertSame(2, $id);
    }
}
