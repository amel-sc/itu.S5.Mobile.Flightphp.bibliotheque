<?php

namespace App\Model;

use flight\ActiveRecord;
use PDO;

class Formation extends ActiveRecord
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        parent::__construct($db, 'formations');

        $this->db = $db;
    }

    public function getAllFormation()
    {
        $sql = "SELECT * FROM formations ORDER BY id ASC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}