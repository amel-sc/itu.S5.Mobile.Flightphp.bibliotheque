<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\PretController;
use App\Model\Livre;
use App\Model\Pret;
use App\Model\Utilisateur;
use App\Utils\Auth;
use flight\Engine;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Historique des prêts : affichage dans le détail d'un prêt.
 */
class PretDetailHistoriqueTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    /**
     * @return Engine&MockObject
     */
    private function engine(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'notFound'])
            ->getMock();
    }

    private function controleur(Engine $app, Pret $pret, bool $gestion, int $idConnecte): PretController
    {
        $auth = $this->createMock(Auth::class);
        $auth->method('peutGerer')->willReturn($gestion);
        $auth->method('id')->willReturn($idConnecte);

        return new PretController(
            $app,
            $pret,
            $this->createMock(Livre::class),
            $this->createMock(Utilisateur::class),
            $auth
        );
    }

    public function testLeDetailAfficheLHistoriqueDuPret(): void
    {
        $historique = [
            ['ancien_statut' => null, 'nouveau_statut' => 'en_cours', 'date_changement' => '2026-12-01 08:00:00'],
            ['ancien_statut' => 'en_cours', 'nouveau_statut' => 'rendu', 'date_changement' => '2026-12-10 09:00:00'],
        ];

        $pret = $this->createMock(Pret::class);
        $pret->method('trouver')->willReturn(['id' => 5, 'id_utilisateur' => 7, 'statut' => 'rendu']);
        $pret->expects($this->once())->method('historique')->with(5)->willReturn($historique);

        $app = $this->engine();
        $app->expects($this->once())
            ->method('render')
            ->with('prets/detail', $this->callback(static function (array $data) use ($historique): bool {
                return $data['historique'] === $historique;
            }));

        $this->controleur($app, $pret, true, 4)->show('5');
    }

    public function testUnAdherentNeVoitPasLHistoriqueDuPretDUnAutre(): void
    {
        $pret = $this->createMock(Pret::class);
        $pret->method('trouver')->willReturn(['id' => 5, 'id_utilisateur' => 7, 'statut' => 'en_cours']);
        $pret->expects($this->never())->method('historique');

        $app = $this->engine();
        $app->expects($this->never())->method('render');
        $app->expects($this->once())->method('notFound');

        // Adhérent 8 connecté, prêt de l'adhérent 7
        $this->controleur($app, $pret, false, 8)->show('5');
    }
}
