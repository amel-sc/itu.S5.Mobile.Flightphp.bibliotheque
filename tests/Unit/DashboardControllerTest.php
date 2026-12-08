<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Model\Statistique;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class DashboardControllerTest extends TestCase
{
    public function testIndexAfficheLesQuatreCartesEtLeGraphique(): void
    {
        $statistique = $this->createMock(Statistique::class);
        $statistique->method('indicateurs')->willReturn([
            'prets_en_cours' => 5,
            'prets_en_retard' => 2,
            'livres_catalogue' => 30,
            'adherents_actifs' => 12,
        ]);
        $statistique->method('pretsParMois')->willReturn([
            ['mois' => '2026-12', 'libelle' => 'déc. 2026', 'total' => 5],
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'dashboard',
                $this->callback(function (array $data): bool {
                    $valeurs = array_column($data['cartes'], 'valeur');
                    $liens = array_column($data['cartes'], 'lien');

                    return $valeurs === [5, 2, 30, 12]
                        && $liens === ['/prets?statut=en%20cours', '/prets?statut=en%20retard', '/livres', '/adherent']
                        && count($data['pretsParMois']) === 1
                        && preg_match('#^\d{2}/\d{2}/\d{4} à \d{2}:\d{2}$#u', $data['dateDonnees']) === 1;
                })
            );

        (new DashboardController($app, $statistique))->index();
    }
}
