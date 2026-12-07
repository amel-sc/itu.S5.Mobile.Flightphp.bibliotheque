<?php

namespace App\Middleware;

use flight\Engine;
use App\Model\Utilisateur;
use App\Model\Role;

class RoleMiddleware
{
    private Engine $app;
    private Utilisateur $utilisateur;
    private Role $role;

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
        $rolesAutorises = $params['roles'] ?? [];

        // find utilisateur by id
        $user = $this->utilisateur->findById($_SESSION['id_user']);

        $roleUtilisateur = $this->role->findById($user['id_role']);

        if (!in_array($roleUtilisateur, $rolesAutorises, true)) {
            $this->app->response()->status(403);

            $this->app->render('erreurs/403', [
                'titre' => 'Accès interdit',
                'nonce' => $this->app->get('csp_nonce')
            ]);

            exit;
        }
    }
}