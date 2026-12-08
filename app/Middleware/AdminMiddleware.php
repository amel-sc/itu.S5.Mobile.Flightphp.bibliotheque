<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Auth;

/** Réservé à l'administrateur. */
class AdminMiddleware extends RoleMiddleware
{
    /** @var list<string> */
    protected array $rolesAutorises = [Auth::ROLE_ADMIN];
}
