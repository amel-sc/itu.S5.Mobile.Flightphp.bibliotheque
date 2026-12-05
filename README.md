# Before Running project

## create .env file in project root
```text
# Application
APP_ENV=development
APP_DEBUG=true
FLIGHT_BASE_URL=/
APP_TIMEZONE=UTC

# Database — env wins over config.php for these keys when set
# Drivers: sqlite | mysql | (empty to disable)
DB_DRIVER=sqlite
DB_HOST=localhost
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=
# Absolute or project-relative path for SQLite
DB_SQLITE_PATH=
```

## create config.php file
Copy the content of the `app/config/config_sample.php` file to `app/config/config.php`

## install or enable PHP's dom extension
```bash
sudo apt install php8.5-xml
```
- 8-5 depends on the php version used

## intall composer
```bash
sudo apt install composer
```

## init project files
```bash
composer install
```

## update project dependencies
```bash
composer require flightphp/core
```

## migration of database
The migration is base on database config.
If sqlite, the migration will use sqlite, if mysql, the migration will use mysql.
For sqlite file the file ends with `.sql`, for mysql the file ends with `.mysql.sql`
### to migrate
```bash
php runway migrate
```
or (based on configuration)
```bash
composer exec runway migrate
```

# Use file .php not .twig
## In config/bootstrap.php
Rectify the line 
```php
$app->set('flight.views.extension', '.twig');
```
to
```php
$app->set('flight.views.extension', '.php');
```

## In config/services.php
Delete this block of code
```php
$app->map('render', function (string $template, array $data = []) use ($app, $twig) {
    // Allow "welcome" or "welcome.twig"
    if (substr($template, -5) !== '.twig') {
        $template .= '.twig';
    }
    $app->response()->write($twig->render($template, $data));
});
```
# Use bootstrap for css and js
- add the bootstrap file in :
    - `public/assets/bootstrap/css/bootstrap.min.css` : for css
    - `public/assets/bootstrap/js/bootstrap.bundle.min.css` : for js

# Create layout for pages
## Create layout
In directory `views/layouts/` :
- `html-head.php`
```php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/bootstrap/css/bootstrap.min.css">
    <title><?= $titre ?? 'Bibliotheque' ?></title>
</head>
<body>
```
- `html-foot.php`
```php
    <script src="/assets/bootstrap/js/bootstrap.bundle.min.js"></script>    
</body>
</html>
```
- usage : `views/test/index.php`
```php
<?php require __DIR__ . '/../layouts/html-head.php' ?>

<div>
    <h1>This is a test for php file</h1>
</div>

<?php require __DIR__ . '/../layouts/html-foot.php' ?>

```

# use PDO php
## Create connection in app/Utils/Database.php
```php
<?php

declare(strict_types=1);

namespace App\Utils;

use PDO;

class Database
{
    private PDO $connection;

    public function __construct()
    {
        $databasePath = dirname(__DIR__, 2)
            . '/database.sqlite';

        $this->connection = new PDO(
            'sqlite:' . $databasePath
        );

        $this->connection->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $this->connection->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE,
            PDO::FETCH_ASSOC
        );
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }
}
```
## rectify app/config/services.php
### remove code for DatabaseFactory
```php
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    // Optional Flight::db() for ecosystem code; app layer should inject SimplePdo
    $app->map('db', function () use ($db) {
        return $db;
    });
}
```
### add code for Database
```php
use App\Utils\Database;
use PDO;

$database = new Database();

$pdo = $database->getConnection();

$app->set('db', $pdo);

// add in the substitutions : PDO::class => $pdo,
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Environment::class => $twig,
    Session::class => $session,
    PDO::class => $pdo,
];
```
## usage in controller
```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Formation;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;

/**
 * Example CRUD-ish controller using ActiveRecord + SimplePdo.
 * Run `php runway migrate` first so the posts table exists.
 */
class FormationController
{
    /** @var Engine<object> */
    private $app;

    /** @var PDO */
    private $db;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    // function to findAll
    public function index(): void {
        $sql = "SELECT * FROM formations ORDER BY id ASC";

        $stmt = $this->db->query($sql);

        $formations = $stmt->fetchAll();

        $this->app->render('formation/index', [
            'titre' => 'Formation - Liste',
            'formations' => $formations 
        ]);
    }
}
```