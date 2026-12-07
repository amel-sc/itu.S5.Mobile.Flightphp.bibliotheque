<?php 

namespace App\Model;

use PDO;

class Utilisateur {
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // function to verify if utilisateur email exist
    function findByEmail($email) {
        $sql = "SELECT * FROM utilisateur WHERE email = ?";
        $stmt = dbconnect()->prepare($sql);

        $stmt->execute([$email]);

        // récupère UNE seule ligne
        $email = $stmt->fetch(PDO::FETCH_ASSOC);

        return $email; // false si aucun résultat
    }
}
?>