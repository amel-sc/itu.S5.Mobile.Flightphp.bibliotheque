<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\GestionMiddleware;
use App\Utils\Auth;
use flight\Engine;
use flight\net\Response;
use flight\template\View;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RoleMiddlewareTest extends TestCase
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
     * @return Auth&MockObject
     */
    private function auth(string $role): Auth
    {
        $auth = $this->createMock(Auth::class);
        $auth->method('estConnecte')->willReturn($role !== 'visiteur');
        $auth->method('role')->willReturn($role);
        $auth->method('aUnRole')->willReturnCallback(
            static function (array $roles) use ($role): bool {
                return $role !== 'visiteur' && in_array($role, $roles, true);
            }
        );

        return $auth;
    }

    /**
     * response(), halt() et view() sont des méthodes "mappées" (__call) de Engine.
     *
     * @return Engine&MockObject
     */
    private function engine(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response', 'halt', 'view'])
            ->getMock();
    }

    public function testVisiteurRedirigeVersConnexion(): void
    {
        $response = new Response();
        $app = $this->engine();
        $app->method('response')->willReturn($response);
        $app->expects($this->once())->method('halt')->with(303);

        (new AuthMiddleware($app, $this->auth('visiteur')))->before([]);

        $this->assertSame('/connexion', $response->getHeader('Location'));
        $this->assertNotNull($_SESSION['flash']['connexion-error'] ?? null);
    }

    public function testConnecteNePassePasParLaRedirection(): void
    {
        $app = $this->engine();
        $app->expects($this->never())->method('halt');

        (new AuthMiddleware($app, $this->auth('adherent')))->before([]);
    }

    public function testVisiteurSurPageGestionEstRedirige(): void
    {
        $app = $this->engine();
        $app->method('response')->willReturn(new Response());
        $app->expects($this->once())->method('halt')->with(303);
        $app->expects($this->never())->method('view');

        (new GestionMiddleware($app, $this->auth('visiteur')))->before([]);
    }

    public function testAdherentSurPageGestionRecoit403(): void
    {
        $view = $this->createMock(View::class);
        $view->expects($this->once())
            ->method('fetch')
            ->with('erreurs/403', $this->anything())
            ->willReturn('<p>403</p>');

        $app = $this->engine();
        $app->method('view')->willReturn($view);
        $app->expects($this->once())->method('halt')->with(403, '<p>403</p>');

        (new GestionMiddleware($app, $this->auth('adherent')))->before([]);
    }

    public function testBibliothecaireEtAdminAccedentALaGestion(): void
    {
        foreach (['bibliothecaire', 'admin'] as $role) {
            $app = $this->engine();
            $app->expects($this->never())->method('halt');

            (new GestionMiddleware($app, $this->auth($role)))->before([]);
        }
    }

    public function testBibliothecaireRefuseSurPageAdmin(): void
    {
        $view = $this->createMock(View::class);
        $view->method('fetch')->willReturn('403');

        $app = $this->engine();
        $app->method('view')->willReturn($view);
        $app->expects($this->once())->method('halt')->with(403);

        (new AdminMiddleware($app, $this->auth('bibliothecaire')))->before([]);
    }
}
