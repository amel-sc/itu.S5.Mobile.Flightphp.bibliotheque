<?php

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\FlashData;
use App\Model\Utilisateur;
use App\Model\Langue;
use App\Model\Role;
use flight\Engine;
use App\Model\Token;

class EmailController
{
    private Engine $app;
    private Token $token;

    public function __construct(
        Engine $app,
        Token $token
    ) {
        $this->app = $app;
        $this->token = $token;
    }
}
