<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\HomeController;
use App\Controller\LivreController;
use App\Controller\PretController;
use App\Model\AuditLog;
use App\Model\Auteur;
use App\Model\Genre;
use App\Model\Livre;
use App\Model\Pret;
use App\Model\Utilisateur;
use App\Utils\Auth;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Chaque action affiche un message de succès (vert) ou d'erreur (rouge) :
 * message flash 'succes' / 'erreur' avant la redirection, puis passé à la vue
 * sous le nom messageFlash / messageErreur.
 */
class MessageActionTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    /**
     * @param array<string, mixed> $donnees données POST
     * @return Engine&MockObject
     */
    private function engine(array $donnees = []): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'render', 'halt'])
            ->getMock();

        $app->method('request')->willReturn(new Request([
            'method' => 'POST',
            'url' => '',
            'base' => '/',
            'type' => '',
            'data' => new Collection($donnees),
            'query' => new Collection([]),
        ]));

        // Plus de page d'erreur brute : les erreurs passent par une notification
        $app->expects($this->never())->method('halt');

        return $app;
    }

    /**
     * @param Engine&MockObject $app
     */
    private function pretController(Engine $app, Pret $pret): PretController
    {
        $auth = $this->createMock(Auth::class);
        $auth->method('id')->willReturn(1);

        return new PretController(
            $app,
            $pret,
            $this->createMock(Livre::class),
            $this->createMock(Utilisateur::class),
            $auth
        );
    }

    /**
     * @param Engine&MockObject $app
     */
    private function livreController(Engine $app, Livre $livre): LivreController
    {
        return new LivreController(
            $app,
            $livre,
            $this->createMock(Genre::class),
            $this->createMock(Auteur::class),
            $this->createMock(Pret::class),
            $this->createMock(Auth::class),
            $this->createMock(AuditLog::class)
        );
    }

    public function testPretEnregistreAfficheUnSucces(): void
    {
        $pret = $this->createMock(Pret::class);
        $pret->method('creer')->willReturn(['succes' => true, 'message' => '']);

        $app = $this->engine(['id_livre' => '3', 'id_utilisateur' => '4']);
        $app->expects($this->once())->method('redirect')->with('/prets');

        $this->pretController($app, $pret)->store();

        $this->assertSame('Le prêt a été enregistré avec succès.', $_SESSION['flash']['succes'] ?? null);
    }

    public function testPretRefuseAfficheLErreurSurLeFormulaire(): void
    {
        $pret = $this->createMock(Pret::class);
        $pret->method('creer')->willReturn(['succes' => false, 'message' => 'Livre indisponible.']);

        $app = $this->engine(['id_livre' => '3', 'id_utilisateur' => '4']);
        $app->expects($this->once())->method('redirect')->with('/prets/nouveau');

        $this->pretController($app, $pret)->store();

        $this->assertSame('Livre indisponible.', $_SESSION['flash']['erreur'] ?? null);
    }

    public function testPretSansSelectionAfficheUneErreur(): void
    {
        $pret = $this->createMock(Pret::class);
        $pret->expects($this->never())->method('creer');

        $app = $this->engine([]);
        $app->expects($this->once())->method('redirect')->with('/prets/nouveau');

        $this->pretController($app, $pret)->store();

        $this->assertNotNull($_SESSION['flash']['erreur'] ?? null);
    }

    public function testRetourDuLivreAfficheUnSucces(): void
    {
        $pret = $this->createMock(Pret::class);
        $pret->method('retourner')->willReturn(true);

        $app = $this->engine(['confirmer_retour' => '1']);
        $app->expects($this->once())->method('redirect')->with('/prets/7');

        $this->pretController($app, $pret)->retourner('7');

        $this->assertSame('Le retour du livre a été enregistré avec succès.', $_SESSION['flash']['succes'] ?? null);
    }

    public function testRetourNonConfirmeAfficheUneErreur(): void
    {
        $pret = $this->createMock(Pret::class);
        $pret->expects($this->never())->method('retourner');

        $app = $this->engine([]);
        $app->expects($this->once())->method('redirect')->with('/prets/7');

        $this->pretController($app, $pret)->retourner('7');

        $this->assertSame('Veuillez confirmer la réception du livre.', $_SESSION['flash']['erreur'] ?? null);
    }

    public function testLivreSupprimeAfficheUnSucces(): void
    {
        $livre = $this->createMock(Livre::class);
        $livre->method('supprimer')->willReturn(['succes' => true, 'message' => '']);

        $app = $this->engine();
        $app->expects($this->once())->method('redirect')->with('/livres');

        $this->livreController($app, $livre)->destroy('5');

        $this->assertSame('Le livre a été supprimé avec succès.', $_SESSION['flash']['succes'] ?? null);
    }

    public function testLivreNonSupprimeAfficheLErreurSurLaFiche(): void
    {
        $livre = $this->createMock(Livre::class);
        $livre->method('supprimer')->willReturn(['succes' => false, 'message' => 'Ce livre a des prêts en cours.']);

        $app = $this->engine();
        $app->expects($this->once())->method('redirect')->with('/livres/5');

        $this->livreController($app, $livre)->destroy('5');

        $this->assertSame('Ce livre a des prêts en cours.', $_SESSION['flash']['erreur'] ?? null);
    }

    public function testLeMessageFlashEstPasseALaVueSousLeNomMessageFlash(): void
    {
        $_SESSION['flash']['succes'] = 'Connexion réussie. Bienvenue !';

        $app = $this->engine();
        $app->expects($this->once())
            ->method('render')
            ->with('home/index', $this->callback(static function (array $data): bool {
                return ($data['messageFlash'] ?? null) === 'Connexion réussie. Bienvenue !';
            }));

        (new HomeController($app))->index();

        // Lu une seule fois : il ne réapparaît pas à la page suivante
        $this->assertArrayNotHasKey('succes', $_SESSION['flash']);
    }
}
