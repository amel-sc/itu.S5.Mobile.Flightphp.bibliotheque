<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuditLogController;
use App\Model\AuditLog;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Étape 6 du journal : écran /admin/journal.
 */
class AuditLogControllerTest extends TestCase
{
    /**
     * @param array<string, mixed> $query paramètres GET
     * @return Engine&MockObject
     */
    private function engine(array $query): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render'])
            ->getMock();

        $app->method('request')->willReturn(new Request([
            'method' => 'GET',
            'url' => '',
            'base' => '/',
            'type' => '',
            'data' => new Collection([]),
            'query' => new Collection($query),
        ]));

        return $app;
    }

    public function testFiltresValidesPassesAuModeleEtALaVue(): void
    {
        $journal = $this->createMock(AuditLog::class);
        $filtres = [
            'action' => 'suppression',
            'id_utilisateur' => 2,
            'date_debut' => '2026-12-01',
            'date_fin' => '2026-12-11',
        ];

        $journal->expects($this->once())->method('compter')->with($filtres)->willReturn(45);
        // 45 lignes, 20 par page, page 3 -> décalage 40
        $journal->expects($this->once())->method('rechercher')->with($filtres, 20, 40)->willReturn([]);
        $journal->method('utilisateurs')->willReturn([]);

        $app = $this->engine([
            'action' => 'suppression',
            'utilisateur' => '2',
            'date_debut' => '2026-12-01',
            'date_fin' => '2026-12-11',
            'page' => '3',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('admin/journal', $this->callback(static function (array $data): bool {
                return $data['action'] === 'suppression'
                    && $data['idUtilisateur'] === 2
                    && $data['pagination']->getCurrentPage() === 3
                    && $data['pagination']->getTotalPages() === 3
                    && ($data['actions']['connexion_echec'] ?? null) === 'Connexion échouée';
            }));

        (new AuditLogController($app, $journal))->index();
    }

    public function testFiltresInconnusOuMalFormesSontIgnores(): void
    {
        $journal = $this->createMock(AuditLog::class);
        $journal->expects($this->once())
            ->method('compter')
            ->with(['action' => '', 'id_utilisateur' => 0, 'date_debut' => '', 'date_fin' => ''])
            ->willReturn(0);
        $journal->method('rechercher')->willReturn([]);
        $journal->method('utilisateurs')->willReturn([]);

        $app = $this->engine([
            'action' => "'; DROP TABLE journal_action; --",
            'utilisateur' => '-5',
            'date_debut' => '11/12/2026',
            'date_fin' => '2026-02-30',
        ]);
        $app->expects($this->once())->method('render');

        (new AuditLogController($app, $journal))->index();
    }

    public function testLigneLisiblePourLAffichage(): void
    {
        $controleur = new AuditLogController($this->engine([]), $this->createMock(AuditLog::class));

        $ligne = $controleur->preparerLigne([
            'action' => 'modification',
            'id_utilisateur' => 2,
            'table_cible' => 'livre',
            'id_cible' => 7,
            'details' => '{"titre":"Le Petit Prince","changements":{"annee":{"avant":"1943","apres":"1946"}}}',
            'date_action' => '2026-12-11 06:24:17',
            'nom_utilisateur' => 'Biblio',
            'prenom_utilisateur' => 'Bob',
            'email_utilisateur' => 'bob@exemple.com',
        ]);

        $this->assertSame('Modification', $ligne['action']);
        $this->assertSame('Bob Biblio (bob@exemple.com)', $ligne['auteur']);
        $this->assertSame('livre #7', $ligne['cible']);
        $this->assertSame(['Titre : Le Petit Prince', 'Changements : annee : 1943 → 1946'], $ligne['details']);
        $this->assertMatchesRegularExpression('#^\d{2}/12/2026 \d{2}:24:17$#', $ligne['date']);
    }

    public function testConnexionEchoueeSansAuteur(): void
    {
        $controleur = new AuditLogController($this->engine([]), $this->createMock(AuditLog::class));

        $ligne = $controleur->preparerLigne([
            'action' => 'connexion_echec',
            'id_utilisateur' => null,
            'table_cible' => 'utilisateur',
            'id_cible' => null,
            'details' => '{"email":"x@y.z","motif":"email_inconnu","ip":"127.0.0.1"}',
            'date_action' => '2026-12-11 06:24:17',
            'nom_utilisateur' => null,
            'prenom_utilisateur' => null,
            'email_utilisateur' => null,
        ]);

        $this->assertSame('Connexion échouée', $ligne['action']);
        $this->assertSame('text-bg-danger', $ligne['badge']);
        $this->assertSame('—', $ligne['auteur']);
        $this->assertSame('utilisateur', $ligne['cible']);
        $this->assertSame(['Email : x@y.z', 'Motif : email_inconnu', 'IP : 127.0.0.1'], $ligne['details']);
    }
}
