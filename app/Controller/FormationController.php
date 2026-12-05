<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Formation;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Example CRUD-ish controller using ActiveRecord + SimplePdo.
 * Run `php runway migrate` first so the posts table exists.
 */
class FormationApiController
{
    /** @var Engine<object> */
    private $app;

    /** @var SimplePdo */
    private $db;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    // function to findAll
    public function findAll(): void {
        $formation = new Formation($this->db);
        $formations = $formation->orderByColumn('id', 'ASC')->findAll();

        $this->app->render('formation/index', [
            'titre' => 'Formation - Liste',
            'formations' => $formations 
        ]);
    }
}
