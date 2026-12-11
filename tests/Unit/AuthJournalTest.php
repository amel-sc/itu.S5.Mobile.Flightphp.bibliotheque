<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Model\AuditLog;
use App\Model\Langue;
use App\Model\Role;
use App\Model\Utilisateur;
use App\Utils\Auth;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Étape 3 du journal : connexions réussies / échouées et déconnexions.
 */
class AuthJournalTest extends TestCase
{
    /** @var AuditLog&MockObject */
    private AuditLog $journal;

    /** @var Utilisateur&MockObject */
    private Utilisateur $utilisateurs;

    /** @var Auth&MockObject */
    private Auth $auth;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->journal = $this->createMock(AuditLog::class);
        $this->utilisateurs = $this->createMock(Utilisateur::class);
        $this->auth = $this->createMock(Auth::class);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    /**
     * @param array<string, mixed> $donnees données POST
     */
    private function controleur(array $donnees = []): AuthController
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
            'ip' => '192.168.1.20',
            'data' => new Collection($donnees),
            'query' => new Collection([]),
        ]));

        $role = $this->createMock(Role::class);
        $role->method('findById')->willReturn(['id' => 3, 'nom' => 'adherent']);
        $role->method('findByNom')->willReturn(['id' => 3, 'nom' => 'adherent']);

        $langue = $this->createMock(Langue::class);
        $langue->method('findById')->willReturn(['id' => 1, 'nom' => 'Français']);

        return new AuthController(
            $app,
            $this->utilisateurs,
            $langue,
            $role,
            $this->auth,
            $this->journal
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function compte(string $mdp, ?string $supprimeLe = null): array
    {
        return [
            'id' => 8,
            'email' => 'jeanne@exemple.com',
            'mdp' => password_hash($mdp, PASSWORD_DEFAULT),
            'id_role' => 3,
            'deleted_at' => $supprimeLe,
        ];
    }

    /**
     * Vérifie un échec de connexion : jamais le mot de passe dans les détails.
     */
    private function attendreEchec(?int $idCible, string $motif): void
    {
        $this->journal->expects($this->once())
            ->method('enregistrer')
            ->with(
                AuditLog::CONNEXION_ECHEC,
                null,
                'utilisateur',
                $idCible,
                $this->callback(static function (array $details) use ($motif): bool {
                    return $details === [
                        'email' => 'jeanne@exemple.com',
                        'motif' => $motif,
                        'ip' => '192.168.1.20',
                    ];
                })
            );
    }

    public function testEmailInconnuEstEnregistre(): void
    {
        $this->utilisateurs->method('findByEmail')->willReturn(false);
        $this->attendreEchec(null, 'email_inconnu');

        $this->controleur(['email' => 'jeanne@exemple.com', 'mdp' => 'MotDePasse1'])->connexion();
    }

    public function testMauvaisMotDePasseEstEnregistreSansLeMotDePasse(): void
    {
        $this->utilisateurs->method('findByEmail')->willReturn($this->compte('BonMotDePasse'));
        $this->attendreEchec(8, 'mot_de_passe_incorrect');
        $this->auth->expects($this->never())->method('connecter');

        $this->controleur(['email' => 'jeanne@exemple.com', 'mdp' => 'MauvaisMotDePasse'])->connexion();
    }

    public function testCompteSupprimeEstEnregistre(): void
    {
        $this->utilisateurs->method('findByEmail')->willReturn($this->compte('BonMotDePasse', '2026-12-01 10:00:00'));
        $this->attendreEchec(8, 'compte_supprime');

        $this->controleur(['email' => 'jeanne@exemple.com', 'mdp' => 'BonMotDePasse'])->connexion();
    }

    public function testConnexionReussieEstEnregistree(): void
    {
        $this->utilisateurs->method('findByEmail')->willReturn($this->compte('BonMotDePasse'));
        $this->auth->expects($this->once())->method('connecter');

        $this->journal->expects($this->once())
            ->method('enregistrer')
            ->with(AuditLog::CONNEXION, 8, 'utilisateur', 8, ['ip' => '192.168.1.20']);

        $this->controleur(['email' => 'jeanne@exemple.com', 'mdp' => 'BonMotDePasse'])->connexion();
    }

    public function testDeconnexionEstEnregistreeAvantLaFinDeSession(): void
    {
        $this->auth->method('id')->willReturn(8);

        $ordre = [];
        $this->journal->expects($this->once())
            ->method('enregistrer')
            ->with(AuditLog::DECONNEXION, 8, 'utilisateur', 8)
            ->willReturnCallback(static function () use (&$ordre): bool {
                $ordre[] = 'journal';
                return true;
            });
        $this->auth->expects($this->once())
            ->method('deconnecter')
            ->willReturnCallback(static function () use (&$ordre): void {
                $ordre[] = 'deconnexion';
            });

        $this->controleur()->deconnexion();

        $this->assertSame(['journal', 'deconnexion'], $ordre);
    }

    public function testInscriptionEstEnregistreeCommeCreation(): void
    {
        $this->utilisateurs->method('findByEmail')->willReturn(false);
        $this->utilisateurs->method('new')->willReturn(15);

        // L'auteur est le nouvel inscrit (15), jamais le mot de passe
        $this->journal->expects($this->once())
            ->method('enregistrer')
            ->with(AuditLog::CREATION, 15, 'utilisateur', 15, [
                'email' => 'jeanne@exemple.com',
                'nom' => 'Rakoto',
                'prenom' => 'Jeanne',
                'role' => 'adherent',
                'origine' => 'inscription',
            ]);

        $this->controleur([
            'email' => 'jeanne@exemple.com',
            'nom' => 'Rakoto',
            'prenom' => 'Jeanne',
            'langue' => '1',
            'mdp' => 'MotDePasse123',
        ])->inscription();
    }
}
