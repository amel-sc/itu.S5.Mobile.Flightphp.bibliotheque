<?php
namespace App\api\v2;

// api/v2/CommandePresenterV2.php
class CommandePresenterV2
{
    public static function presenter(array $c): array
    {
        return [
            'id'            => (int) $c['id'],
            'id_livre'      => (int) $c['id_livre'],
            'id_utilisateur'      => (int) $c['id_utilisateur'],
            'id_bibliothecaire'      => (int) $c['id_bibliothecaire'],
            'date_pret' => $c['date_pret'],
            'date_retour_prevue' => $c['date_retour_prevue'],
            'id_statut' => $c['id_statut'],
            'email_emprunteur' => $c['email_emprunteur'],
            'titre_livre' => $c['titre_livre'],
            'isbn' => $c['isbn'],
            'adherent' => ['nom' => $c['nom_adherent'], 'prenom' => $c['prenom_adherent'], 'email' => $c['email_adherent']],
            'bibliothecaire' => ['nom' => $c['nom_bibliothecaire'], 'prenom' => $c['prenom_bibliothecaire']],
            'statut'        => $c['statut'],
        ];
    }
}