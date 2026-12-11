<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\FlashData;
use flight\Engine;

class HomeController
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        $this->app->render('home/index', [
            'titre' => 'Accueil - Bibliothèque',
            'messageFlash' => FlashData::getFlash('succes'),
        ]);
    }
}