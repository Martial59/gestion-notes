<?php
// Paramètres de connexion à PostgreSQL.
// Priorité (du plus faible au plus fort) :
//   1. valeurs par défaut ci-dessous
//   2. fichier config/config.local.php (jamais versionné, voir config.local.example.php)
//   3. variables d'environnement DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS
$config = [
    'host'   => '127.0.0.1',
    'port'   => '5432',
    'dbname' => 'gestion_notes',
    'user'   => 'postgres',
    'pass'   => '',
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_merge($config, require $local);
}

foreach (['host' => 'DB_HOST', 'port' => 'DB_PORT', 'dbname' => 'DB_NAME',
          'user' => 'DB_USER', 'pass' => 'DB_PASS'] as $cle => $variable) {
    $valeur = getenv($variable);
    if ($valeur !== false) {
        $config[$cle] = $valeur;
    }
}

return $config;
