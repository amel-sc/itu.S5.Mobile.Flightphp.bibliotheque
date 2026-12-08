<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Auth;

/** Gestion de la bibliothèque : bibliothécaire et administrateur. */
class GestionMiddleware extends RoleMiddleware
{
    /** @var list<string> */
    protected array $rolesAutorises = Auth::ROLES_GESTION;
}
