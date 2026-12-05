<?php

declare(strict_types=1);

namespace App\Controller\api;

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

        $this->app->json($formations, 200, true, 'utf-8', JSON_PRETTY_PRINT);
    }

    // function to create new formation
    public function add(): void {
        $formation = new Formation($this->db);

        // get information from POST body
        $data_json = file_get_contents('php://input');
        $data = json_decode($data_json, true);

        if (empty($data['titre']) || trim($data['titre']) == "") {
            $this->app->json(['erreur' => 'Le titre est null'], 400, true, 'utf-8', JSON_PRETTY_PRINT);
            return;
        }

        // insert new livre
        $stmt = $formation->prepare('INSERT INTO formations (titre, description, niveau) VALUES (?,?,?)');
        $stmt->execute([$data['titre'], $data['description'], $data['niveau']]); 
        
        $this->app->json(['message' => "Nombre de ligne affectée : ".$stmt->rowCount()], 201, true, 'utf-8', JSON_PRETTY_PRINT);
    }

    // function to find one formation by id
    public function findById($id): void {
        $formation = new Formation($this->db);
        $formation->find((int) $id);

        if (!$formation->isHydrated()) {
            $this->app->json(['error' => 'Formation not found'], 404);
            return;
        }

        $this->app->json([
            'id' => $formation->id,
            'titre' => $formation->titre,
            'decription' => $formation->decription,
            'niveau' => $formation->niveau,
        ], 200, true, 'utf-8', JSON_PRETTY_PRINT);
    }
}
