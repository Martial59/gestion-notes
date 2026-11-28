<?php
declare(strict_types=1);

// Usage : php bin\verifier-connexion.php
require __DIR__ . '/../src/bootstrap.php';

use App\Database;

$config = require __DIR__ . '/../config/config.php';
echo "Tentative de connexion : {$config['user']}@{$config['host']}:{$config['port']}/{$config['dbname']}" . PHP_EOL;

try {
    $pdo = Database::connect();
    $base = $pdo->query('SELECT current_database()')->fetchColumn();
    $tables = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY 1")
        ->fetchAll(PDO::FETCH_COLUMN);
    echo "Connexion reussie a la base $base." . PHP_EOL;
    echo 'Tables trouvees : ' . ($tables === [] ? '(aucune)' : implode(', ', $tables)) . PHP_EOL;
    foreach (['etudiants', 'notes'] as $attendue) {
        if (!in_array($attendue, $tables, true)) {
            echo "ATTENTION : la table '$attendue' est absente. Executez schema.sql dans cette base." . PHP_EOL;
        }
    }
} catch (PDOException $e) {
    $m = $e->getMessage();
    echo 'ECHEC : ' . $m . PHP_EOL;
    if (str_contains($m, 'could not find driver')) {
        echo "-> L'extension pdo_pgsql n'est pas activee dans php.ini." . PHP_EOL;
    } elseif (str_contains($m, 'password authentication failed')) {
        echo "-> Mot de passe incorrect : verifiez config/config.local.php." . PHP_EOL;
    } elseif (str_contains($m, 'Connection refused') || str_contains($m, 'could not connect')) {
        echo "-> PostgreSQL ne repond pas sur ce port : verifiez le service et le port." . PHP_EOL;
    } elseif (str_contains($m, 'does not exist')) {
        echo "-> La base n'existe pas : creez-la dans pgAdmin." . PHP_EOL;
    }
    exit(1);
}
