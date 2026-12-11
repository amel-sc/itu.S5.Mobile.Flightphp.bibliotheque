<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\LivreController;
use App\Model\AuditLog;
use App\Model\Auteur;
use App\Model\Genre;
use App\Model\Livre;
use App\Model\Pret;
use App\Utils\Auth;
use App\Utils\FlashData;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Étape 4 du journal : création, modification et suppression de livres.
 */
class LivreJournalTest extends TestCase
{
    /** @var AuditLog&MockObject */
    private AuditLog $journal;

    /** @var Livre&MockObject */
    private Livre $livre;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->journal = $this->createMock(AuditLog::class);
        $this->livre = $this->createMock(Livre::class);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    /**
     * @param array<string, mixed> $donnees données POST
     */
    private function controleur(array $donnees = []): LivreController
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'render', 'notFound'])
            ->getMock();

        $app->method('request')->willReturn(new Request([
            'method' => 'POST',
            'url' => '',
            'base' => '/',
            'type' => '',
            'data' => new Collection($donnees),
            'query' => new Collection([]),
        ]));

        // Bibliothécaire connecté : id 4
        $auth = $this->createMock(Auth::class);
        $auth->method('id')->willReturn(4);

        $auteur = $this->createMock(Auteur::class);
        $auteur->method('getAll')->willReturn([]);
        $genre = $this->createMock(Genre::class);
        $genre->method('getAll')->willReturn([]);

        return new LivreController(
            $app,
            $this->livre,
            $genre,
            $auteur,
            $this->createMock(Pret::class),
            $auth,
            $this->journal
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesValides(): array
    {
        return [
            'isbn' => '9780306406157',
            'titre' => 'Le Petit Prince',
            'annee' => '1943',
            'resume' => 'Un aviateur rencontre un petit prince.',
            'id_auteur' => '1',
            'id_genre' => '2',
            'nombre_exemplaires' => '3',
        ];
    }

    public function testCreationEstEnregistreeAvecLeNouvelIdentifiant(): void
    {
        $this->livre->method('isbnExiste')->willReturn(false);
        $this->livre->method('creer')->willReturn(42);

        $this->journal->expects($this->once())
            ->method('enregistrer')
            ->with(AuditLog::CREATION, 4, 'livre', 42, [
                'isbn' => '9780306406157',
                'titre' => 'Le Petit Prince',
                'nombre_exemplaires' => 3,
            ]);

        $donnees = $this->donneesValides();
        $donnees['jeton'] = FlashData::genererJeton('livre_creation');

        $this->controleur($donnees)->store();
    }

    public function testCreationRefuseeNEstPasEnregistree(): void
    {
        $this->livre->expects($this->never())->method('creer');
        $this->journal->expects($this->never())->method('enregistrer');

        // Jeton absent : formulaire refusé
        $this->controleur($this->donneesValides())->store();
    }

    public function testModificationEnregistreSeulementLesChampsChanges(): void
    {
        $avant = $this->donneesValides();
        $avant['id'] = 7;
        $avant['nombre_exemplaires'] = 2;
        $avant['titre'] = 'Petit Prince';

        $this->livre->method('trouver')->willReturn($avant);
        $this->livre->method('isbnExiste')->willReturn(false);

        $this->journal->expects($this->once())
            ->method('enregistrer')
            ->with(AuditLog::MODIFICATION, 4, 'livre', 7, [
                'titre' => 'Petit Prince',
                'changements' => [
                    'titre' => ['avant' => 'Petit Prince', 'apres' => 'Le Petit Prince'],
                    'nombre_exemplaires' => ['avant' => '2', 'apres' => '3'],
                ],
            ]);

        $this->controleur($this->donneesValides())->update('7');
    }

    public function testSuppressionLogiqueEstEnregistree(): void
    {
        $this->livre->method('trouver')->willReturn(['id' => 7, 'titre' => 'Le Petit Prince', 'isbn' => '9780306406157']);
        $this->livre->method('supprimer')->willReturn(['succes' => true, 'message' => '']);

        $this->journal->expects($this->once())
            ->method('enregistrer')
            ->with(AuditLog::SUPPRESSION, 4, 'livre', 7, [
                'type' => AuditLog::SUPPRESSION_LOGIQUE,
                'titre' => 'Le Petit Prince',
                'isbn' => '9780306406157',
            ]);

        $this->controleur()->destroy('7');
    }

    public function testSuppressionRefuseeNEstPasEnregistree(): void
    {
        $this->livre->method('trouver')->willReturn(['id' => 7, 'titre' => 'Le Petit Prince', 'isbn' => '9780306406157']);
        $this->livre->method('supprimer')->willReturn([
            'succes' => false,
            'message' => 'Impossible de supprimer ce livre : il possède un prêt en cours.',
        ]);

        $this->journal->expects($this->never())->method('enregistrer');

        $this->controleur()->destroy('7');
    }

    public function testCreerRenvoieLIdentifiantDuNouveauLivre(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE livre (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            isbn TEXT, titre TEXT, annee INTEGER, resume TEXT,
            id_auteur INTEGER, id_genre INTEGER, nombre_exemplaires INTEGER
        )');
        $db->exec("INSERT INTO livre (isbn, titre) VALUES ('1', 'Premier')");

        $this->assertSame(2, (new Livre($db))->creer($this->donneesValides()));
    }
}
