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