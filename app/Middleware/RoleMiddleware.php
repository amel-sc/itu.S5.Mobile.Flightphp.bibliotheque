<?php

namespace App\Middleware;

use flight\Engine;
use App\Model\Utilisateur;
use App\Model\Role;

abstract class RoleMiddleware
{
    private Engine $app;
    private Utilisateur $utilisateur;
    private Role $role;
    protected array $rolesAutorises = [];

    public function __construct(
        Engine $app, 
        Utilisateur $utilisateur,
        Role $role
    )
    {
        $this->app = $app;
        $this->utilisateur = $utilisateur;
        $this->role = $role;
    }

    public function before(array $params): void
    {
        // find utilisateur by id
        $user = $this->utilisateur->findById($_SESSION['id_user']);

        $role = $this->role->findById($user['id_role']);

        $roleUtilisateur = $role['nom'];

        if (!in_array($roleUtilisateur, $this->rolesAutorises, true)) {
            $this->app->response()->status(403);

            $this->app->render('erreurs/403', [
                'titre' => 'Accès interdit',
                'nonce' => $this->app->get('csp_nonce')
            ]);

            exit;
        }
    }
}