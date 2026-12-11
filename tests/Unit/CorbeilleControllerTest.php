<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CorbeilleController;
use App\Model\AuditLog;
use App\Model\Livre;
use App\Model\Utilisateur;
use App\Utils\Auth;
use App\Utils\FlashData;
use flight\Engine;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Corbeille, étape 3 : restauration et suppression définitive écrites dans le
 * journal ; suppression définitive réservée à l'administrateur.
 */
class CorbeilleControllerTest extends TestCase
{
    /** @var AuditLog&MockObject */
    private AuditLog $journal;

    /** @var Livre&MockObject */
    private Livre $livre;

    /** @var Utilisateur&MockObject */
    private Utilisateur $utilisateur;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->journal = $this->createMock(AuditLog::class);
        $this->livre = $this->createMock(Livre::class);
        $this->utilisateur = $this->createMock(Utilisateur::class);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    private function controleur(string $role = Auth::ROLE_ADMIN): CorbeilleController
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();
        $app->expects($this->once())->method('redirect')->with('/corbeille');

        // Utilisateur connecté : id 1, avec le rôle donné
        $auth = $this->createMock(Auth::class);
        $auth->method('id')->willReturn(1);
        $auth->method('aUnRole')->willReturnCallback(
            static fn (array $roles): bool => in_array($role, $roles, true)
        );

        return new CorbeilleController($app, $this->livre, $this->utilisateur, $auth, $this->journal);
    }

    private function livreEnCorbeille(): void
    {
        $this->livre->method('trouverDansCorbeille')
            ->willReturn(['id' => 7, 'titre' => 'Le Petit Prince', 'isbn' => '9780306406157']);
    }

    private function utilisateurEnCorbeille(): void
    {
        $this->utilisateur->method('trouverDansCorbeille')->willReturn([
            'id' => 3, 'nom' => 'Rakoto', 'prenom' => 'Marie', 'email' => 'marie@exemple.com', 'role' => 'adherent',
        ]);
    }

    /**
     * Affiche l'écran de la corbeille et renvoie les données passées à la vue.
     *
     * @return array<string, mixed>
     */
    private function ecran(string $role): array
    {
        $donnees = [];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())->method('render')
            ->willReturnCallback(static function (string $vue, array $data) use (&$donnees): void {
                $donnees = $data + ['vue' => $vue];
            });

        $auth = $this->createMock(Auth::class);
        $auth->method('aUnRole')->willReturnCallback(
            static fn (array $roles): bool => in_array($role, $roles, true)
        );

        $this->livre->method('listerCorbeille')->willReturn([
            ['id' => 7, 'titre' => 'Le Petit Prince', 'deleted_at' => '2026-12-11 08:30:00', 'nb_prets' => 0],
        ]);
        $this->utilisateur->method('listerCorbeille')->willReturn([
            ['id' => 3, 'email' => 'marie@exemple.com', 'deleted_at' => '2026-12-10 09:00:00', 'nb_prets' => 5],
        ]);

        (new CorbeilleController($app, $this->livre, $this->utilisateur, $auth, $this->journal))->index();

        return $donnees;
    }

    // ---------- Écran ----------

    public function testLAdministrateurVoitLesLivresEtLesUtilisateurs(): void
    {
        FlashData::setFlash('succes', 'Le livre a été restauré avec succès.');

        $donnees = $this->ecran(Auth::ROLE_ADMIN);

        $this->assertSame('corbeille/index', $donnees['vue']);
        $this->assertTrue($donnees['estAdmin']);
        $this->assertCount(1, $donnees['livres']);
        $this->assertCount(1, $donnees['utilisateurs']);
        $this->assertSame('Le livre a été restauré avec succès.', $donnees['messageFlash']);
    }

    public function testLeBibliothecaireNeVoitQueLesLivres(): void
    {
        $this->utilisateur->expects($this->never())->method('listerCorbeille');

        $donnees = $this->ecran(Auth::ROLE_BIBLIOTHECAIRE);

        $this->assertFalse($donnees['estAdmin']);
        $this->assertCount(1, $donnees['livres']);
        $this->assertSame([], $donnees['utilisateurs']);
    }

    // ---------- Restauration ----------

    public function testRestaurationDUnLivreEstEnregistree(): void
    {
        $this->livreEnCorbeille();
        $this->livre->method('restaurer')->willReturn(['succes' => true, 'message' => 'Le livre a été restauré avec succès.']);

        $this->journal->expects($this->once())->method('enregistrer')
            ->with(AuditLog::RESTAURATION, 1, 'livre', 7, ['titre' => 'Le Petit Prince', 'isbn' => '9780306406157']);

        $this->controleur(Auth::ROLE_BIBLIOTHECAIRE)->restaurerLivre('7');

        $this->assertSame('Le livre a été restauré avec succès.', FlashData::getFlash('succes'));
    }

    public function testRestaurationDUnUtilisateurEstEnregistree(): void
    {
        $this->utilisateurEnCorbeille();
        $this->utilisateur->method('restaurer')
            ->willReturn(['succes' => true, 'message' => 'Utilisateur restauré', 'prets' => 2]);

        $this->journal->expects($this->once())->method('enregistrer')
            ->with(AuditLog::RESTAURATION, 1, 'utilisateur', 3, [
                'email' => 'marie@exemple.com',
                'nom' => 'Rakoto',
                'prenom' => 'Marie',
                'prets_rattaches' => 2,
            ]);

        $this->controleur()->restaurerUtilisateur('3');
    }

    public function testRestaurationDUnUtilisateurRefuseeAuBibliothecaire(): void
    {
        $this->utilisateur->expects($this->never())->method('restaurer');
        $this->journal->expects($this->never())->method('enregistrer');

        $this->controleur(Auth::ROLE_BIBLIOTHECAIRE)->restaurerUtilisateur('3');

        $this->assertNotNull(FlashData::getFlash('erreur'));
    }

    // ---------- Suppression définitive ----------

    public function testSuppressionDefinitiveDUnLivreEstEnregistree(): void
    {
        $this->livreEnCorbeille();
        $this->livre->method('supprimerDefinitivement')
            ->willReturn(['succes' => true, 'message' => 'Le livre a été supprimé définitivement.']);

        $this->journal->expects($this->once())->method('enregistrer')
            ->with(AuditLog::SUPPRESSION, 1, 'livre', 7, [
                'type' => AuditLog::SUPPRESSION_DEFINITIVE,
                'titre' => 'Le Petit Prince',
                'isbn' => '9780306406157',
            ]);

        $this->controleur()->supprimerLivre('7');
    }

    public function testSuppressionDefinitiveDUnUtilisateurEstEnregistree(): void
    {
        $this->utilisateurEnCorbeille();
        $this->utilisateur->method('supprimerDefinitivement')
            ->willReturn(['succes' => true, 'message' => 'Utilisateur supprimé définitivement', 'prets' => 5]);

        $this->journal->expects($this->once())->method('enregistrer')
            ->with(AuditLog::SUPPRESSION, 1, 'utilisateur', 3, [
                'type' => AuditLog::SUPPRESSION_DEFINITIVE,
                'email' => 'marie@exemple.com',
                'nom' => 'Rakoto',
                'prenom' => 'Marie',
                'role' => 'adherent',
                'prets_conserves' => 5,
            ]);

        $this->controleur()->supprimerUtilisateur('3');
    }

    public function testSuppressionDefinitiveRefuseeAuBibliothecaire(): void
    {
        $this->livre->expects($this->never())->method('supprimerDefinitivement');
        $this->journal->expects($this->never())->method('enregistrer');

        $this->controleur(Auth::ROLE_BIBLIOTHECAIRE)->supprimerLivre('7');

        $this->assertSame('La suppression définitive est réservée à l\'administrateur.', FlashData::getFlash('erreur'));
    }

    public function testSuppressionDefinitiveRefuseeNEstPasEnregistree(): void
    {
        $this->livreEnCorbeille();
        $this->livre->method('supprimerDefinitivement')->willReturn([
            'succes' => false,
            'message' => 'Impossible de supprimer définitivement ce livre : il apparaît dans 3 prêt(s).',
        ]);

        $this->journal->expects($this->never())->method('enregistrer');

        $this->controleur()->supprimerLivre('7');

        $this->assertStringStartsWith('Impossible', (string) FlashData::getFlash('erreur'));
    }

    public function testElementAbsentDeLaCorbeille(): void
    {
        $this->livre->method('trouverDansCorbeille')->willReturn(null);
        $this->livre->expects($this->never())->method('restaurer');
        $this->journal->expects($this->never())->method('enregistrer');

        $this->controleur()->restaurerLivre('99');

        $this->assertSame('Livre introuvable dans la corbeille.', FlashData::getFlash('erreur'));
    }
}
