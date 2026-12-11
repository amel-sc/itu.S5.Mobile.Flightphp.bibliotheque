<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\Livre;
use App\Model\Utilisateur;
use App\Utils\Auth;
use App\Utils\FlashData;
use flight\Engine;

/**
 * Corbeille : éléments dont deleted_at est rempli (livres, utilisateurs).
 *
 * - Restauration d'un livre : bibliothécaire ou administrateur.
 * - Restauration d'un utilisateur : administrateur.
 * - Suppression définitive : administrateur uniquement.
 * Chaque restauration / suppression définitive réussie est écrite dans le journal.
 */
class CorbeilleController
{
    private const URL = '/corbeille';

    private Engine $app;
    private Livre $livre;
    private Utilisateur $utilisateur;
    private Auth $auth;
    private AuditLog $journal;

    public function __construct(
        Engine $app,
        Livre $livre,
        Utilisateur $utilisateur,
        Auth $auth,
        AuditLog $journal
    ) {
        $this->app = $app;
        $this->livre = $livre;
        $this->utilisateur = $utilisateur;
        $this->auth = $auth;
        $this->journal = $journal;
    }

    // Restaurer un livre de la corbeille
    public function restaurerLivre(string $id): void
    {
        $id = (int) $id;

        // Lu avant la restauration : le journal garde le titre et l'ISBN
        $livre = $this->livre->trouverDansCorbeille($id);

        if ($livre === null) {
            $this->terminer(false, 'Livre introuvable dans la corbeille.');
            return;
        }

        $resultat = $this->livre->restaurer($id);

        if ($resultat['succes']) {
            $this->journal->enregistrer(AuditLog::RESTAURATION, $this->auth->id(), 'livre', $id, [
                'titre' => (string) $livre['titre'],
                'isbn' => (string) $livre['isbn'],
            ]);
        }

        $this->terminer($resultat['succes'], $resultat['message']);
    }

    // Restaurer un utilisateur de la corbeille (ses prêts lui sont rattachés)
    public function restaurerUtilisateur(string $id): void
    {
        if (!$this->estAdmin()) {
            $this->terminer(false, 'Seul un administrateur peut restaurer un utilisateur.');
            return;
        }

        $id = (int) $id;
        $utilisateur = $this->utilisateur->trouverDansCorbeille($id);

        if ($utilisateur === null) {
            $this->terminer(false, 'Utilisateur introuvable dans la corbeille.');
            return;
        }

        $resultat = $this->utilisateur->restaurer($id);

        if ($resultat['succes']) {
            $this->journal->enregistrer(AuditLog::RESTAURATION, $this->auth->id(), 'utilisateur', $id, [
                'email' => (string) $utilisateur['email'],
                'nom' => (string) $utilisateur['nom'],
                'prenom' => (string) $utilisateur['prenom'],
                'prets_rattaches' => $resultat['prets'],
            ]);
        }

        $this->terminer($resultat['succes'], $resultat['message']);
    }

    // Supprimer définitivement un livre (refusé s'il apparaît dans un prêt)
    public function supprimerLivre(string $id): void
    {
        if (!$this->estAdmin()) {
            $this->terminer(false, 'La suppression définitive est réservée à l\'administrateur.');
            return;
        }

        $id = (int) $id;

        // Lu avant la suppression : le livre n'existera plus ensuite
        $livre = $this->livre->trouverDansCorbeille($id);

        if ($livre === null) {
            $this->terminer(false, 'Livre introuvable dans la corbeille.');
            return;
        }

        $resultat = $this->livre->supprimerDefinitivement($id);

        if ($resultat['succes']) {
            $this->journal->enregistrer(AuditLog::SUPPRESSION, $this->auth->id(), 'livre', $id, [
                'type' => AuditLog::SUPPRESSION_DEFINITIVE,
                'titre' => (string) $livre['titre'],
                'isbn' => (string) $livre['isbn'],
            ]);
        }

        $this->terminer($resultat['succes'], $resultat['message']);
    }

    // Supprimer définitivement un utilisateur (ses prêts restent avec son email)
    public function supprimerUtilisateur(string $id): void
    {
        if (!$this->estAdmin()) {
            $this->terminer(false, 'La suppression définitive est réservée à l\'administrateur.');
            return;
        }

        $id = (int) $id;

        // Lu avant la suppression : l'utilisateur n'existera plus ensuite
        $utilisateur = $this->utilisateur->trouverDansCorbeille($id);

        if ($utilisateur === null) {
            $this->terminer(false, 'Utilisateur introuvable dans la corbeille.');
            return;
        }

        $resultat = $this->utilisateur->supprimerDefinitivement($id);

        if ($resultat['succes']) {
            $this->journal->enregistrer(AuditLog::SUPPRESSION, $this->auth->id(), 'utilisateur', $id, [
                'type' => AuditLog::SUPPRESSION_DEFINITIVE,
                'email' => (string) $utilisateur['email'],
                'nom' => (string) $utilisateur['nom'],
                'prenom' => (string) $utilisateur['prenom'],
                'role' => (string) ($utilisateur['role'] ?? ''),
                'prets_conserves' => $resultat['prets'],
            ]);
        }

        $this->terminer($resultat['succes'], $resultat['message']);
    }

    private function estAdmin(): bool
    {
        return $this->auth->aUnRole([Auth::ROLE_ADMIN]);
    }

    // Message (succès en vert, erreur en rouge) puis retour à la corbeille
    private function terminer(bool $succes, string $message): void
    {
        FlashData::setFlash($succes ? 'succes' : 'erreur', $message);
        $this->app->redirect(self::URL);
    }
}
