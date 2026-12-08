<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\HomeController;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexRendersHomePageViaEngine(): void
    {
        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'home/index',
                $this->callback(static function (array $data): bool {
                    // Le rôle n'est plus passé par le contrôleur :
                    // ContexteVueMiddleware le partage avec toutes les vues
                    return ($data['titre'] ?? null) === 'Accueil - Bibliothèque'
                        && !array_key_exists('role', $data);
                })
            );

        $controller = new HomeController($app);
        $controller->index();
    }
}
