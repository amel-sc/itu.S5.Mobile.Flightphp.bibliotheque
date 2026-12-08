<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\Utilisateur;

/**
 * Point d'entrée unique pour l'authentification et les rôles.
 *
 * - La session ne contient que l'identifiant ($_SESSION['id_user']).
 * - Le rôle est relu en base à chaque requête : un changement de rôle ou une
 *   suppression de compte prend effet immédiatement.
 * - Comme FlashData, c'est la seule classe (avec FlashData) qui touche $_SESSION
 *   pour l'utilisateur : contrôleurs, middlewares et vues passent par elle.
 *
 * Enregistrée comme service partagé dans services.php (une instance par requête).
 */
class Auth
{
    public const ROLE_VISITEUR = 'visiteur';
    public const ROLE_ADHERENT = 'adherent';
    public const ROLE_BIBLIOTHECAIRE = 'bibliothecaire';
    public const ROLE_ADMIN = 'admin';

    /** Rôles autorisés à gérer le catalogue, les prêts et le tableau de bord. */
    public const ROLES_GESTION = [self::ROLE_BIBLIOTHECAIRE, self::ROLE_ADMIN];

    private Utilisateur $utilisateurs;

    /** @var array<string, mixed>|null */
    private ?array $utilisateur = null;

    private bool $charge = false;

    public function __construct(Utilisateur $utilisateurs)
    {
        $this->utilisateurs = $utilisateurs;
    }

    /**
     * Ouvre la session de l'utilisateur après vérification du mot de passe.
     *
     * @param array<string, mixed> $utilisateur ligne de la table utilisateur
     */
    public function connecter(array $utilisateur): void
    {
        // Nouvel identifiant de session : empêche la fixation de session
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['id_user'] = (int) $utilisateur['id'];

        $this->charge = false;
        $this->utilisateur = null;
    }

    public function deconnecter(): void
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        $this->charge = true;
        $this->utilisateur = null;
    }

    /**
     * Utilisateur connecté (avec la clé "role"), ou null pour un visiteur.
     *
     * @return array<string, mixed>|null
     */
    public function utilisateur(): ?array
    {
        if ($this->charge) {
            return $this->utilisateur;
        }

        $this->charge = true;
        $id = (int) ($_SESSION['id_user'] ?? 0);

        if ($id <= 0) {
            return null;
        }

        $this->utilisateur = $this->utilisateurs->trouverAvecRole($id);

        // Compte supprimé entre-temps : on ferme la session
        if ($this->utilisateur === null) {
            unset($_SESSION['id_user']);
        }

        return $this->utilisateur;
    }

    public function estConnecte(): bool
    {
        return $this->utilisateur() !== null;
    }

    public function id(): int
    {
        $utilisateur = $this->utilisateur();

        return $utilisateur === null ? 0 : (int) $utilisateur['id'];
    }

    public function role(): string
    {
        $utilisateur = $this->utilisateur();

        return $utilisateur === null ? self::ROLE_VISITEUR : (string) $utilisateur['role'];
    }

    /**
     * @param list<string> $roles
     */
    public function aUnRole(array $roles): bool
    {
        return $this->estConnecte() && in_array($this->role(), $roles, true);
    }

    public function peutGerer(): bool
    {
        return $this->aUnRole(self::ROLES_GESTION);
    }
}
