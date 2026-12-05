<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Example ActiveRecord model for the posts table.
 *
 * @property int         $id
 * @property string      $titre
 * @property string      $description
 * @property string      $niveau
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Formation extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'formations');
    }
}
