<?php
declare(strict_types=1);

namespace App;

use PDO;

/** Connexion PDO à PostgreSQL. Les paramètres viennent de config/config.php. */
final class Database
{
    public static function connect(?array $config = null): PDO
    {
        $c = $config ?? require __DIR__ . '/../config/config.php';
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $c['host'], $c['port'], $c['dbname']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // erreurs SQL = exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // lignes sous forme de tableaux
            PDO::ATTR_EMULATE_PREPARES   => false,                    // vraies requêtes préparées
        ]);
        $pdo->exec("SET client_encoding TO 'UTF8'");
        return $pdo;
    }
}
