<?php

namespace App\Controller;

use App\Model\Formation;
use flight\Engine;
use PDO;

class FormationController
{
    private Engine $app;
    protected Formation $formationModel;

    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->formationModel = new Formation($db);
    }

    public function index(): void
    {
        $formations = $this->formationModel->getAllFormation();

        $this->app->render('formation/index', [
            'titre' => 'Formation - Liste',
            'formations' => $formations
        ]);
    }
}