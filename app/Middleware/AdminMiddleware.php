<?php

namespace App\Middleware;

class AdminMiddleware extends RoleMiddleware
{
    protected array $rolesAutorises = ['admin'];
}

?>