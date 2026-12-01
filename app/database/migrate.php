<?php

/**
 * Runs the database migrations and fills an empty database with seed data.
 * This runs automatically when the php container starts.
 * Run it by hand with: docker compose exec php php database/migrate.php
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/Seeder.php';

use App\Core\Database;
use App\Core\Migrator;

// the database container can take a few seconds before it accepts connections
$db = null;
for ($attempt = 1; $attempt <= 15; $attempt++) {
    try {
        $db = Database::getConnection();
        break;
    } catch (PDOException $e) {
        echo "Waiting for database ({$attempt})...\n";
        sleep(2);
    }
}

if ($db === null) {
    echo "Could not connect to the database.\n";
    exit(1);
}

$migrator = new Migrator($db, __DIR__ . '/migrations');
$ran = $migrator->migrate();

if (count($ran) === 0) {
    echo "Nothing to migrate.\n";
} else {
    foreach ($ran as $migration) {
        echo "Migrated: {$migration}\n";
    }
}

$seeder = new Seeder($db);
echo $seeder->run() ? "Database seeded.\n" : "Seed data already present, skipped.\n";
