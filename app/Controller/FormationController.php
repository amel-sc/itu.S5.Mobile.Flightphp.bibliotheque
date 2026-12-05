<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Formation;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;

/**
 * Example CRUD-ish controller using ActiveRecord + SimplePdo.
 * Run `php runway migrate` first so the posts table exists.
 */
class FormationController
{
    /** @var Engine<object> */
    private $app;

    /** @var PDO */
    private $db;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    // function to findAll
    public function index(): void {
        $sql = "SELECT * FROM formations ORDER BY id ASC";

        $stmt = $this->db->query($sql);

        $formations = $stmt->fetchAll();

        $this->app->render('formation/index', [
            'titre' => 'Formation - Liste',
            'formations' => $formations 
        ]);
    }
}
