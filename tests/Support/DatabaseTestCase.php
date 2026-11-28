<?php
declare(strict_types=1);

namespace Tests\Support;

use App\Database;
use App\GestionNotes;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Base commune des tests d'intégration.
 * Avant CHAQUE test : connexion à la base de TEST et remise à zéro des tables.
 * Les tests sont ainsi indépendants les uns des autres, et la vraie base n'est jamais touchée.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected PDO $pdo;
    protected GestionNotes $service;

    protected function setUp(): void
    {
        $config = require __DIR__ . '/../../config/config.php';
        $config['dbname'] = 'gestion_notes_test';   // toujours la base de TEST, quoi qu'il arrive

        try {
            $this->pdo = Database::connect($config);
        } catch (PDOException $e) {
            $this->fail('Connexion impossible à gestion_notes_test : ' . $e->getMessage());
        }

        // Garde de sécurité : on ne vide jamais une autre base
        $base = $this->pdo->query('SELECT current_database()')->fetchColumn();
        if ($base !== 'gestion_notes_test') {
            $this->fail("Sécurité : base inattendue « $base »");
        }

        $tables = $this->pdo->query("SELECT count(*) FROM pg_tables WHERE schemaname = 'public' AND tablename IN ('etudiants', 'notes')")
            ->fetchColumn();
        if ((int) $tables !== 2) {
            $this->fail("Les tables sont absentes de gestion_notes_test : exécutez database/schema.sql dans cette base.");
        }

        $this->pdo->exec('TRUNCATE etudiants RESTART IDENTITY CASCADE');
        $this->service = new GestionNotes($this->pdo);
    }

    /** Nombre de lignes d'une table. */
    protected function compter(string $table): int
    {
        return (int) $this->pdo->query("SELECT count(*) FROM $table")->fetchColumn();
    }

    /** Vérifie que $action lance une exception du bon type avec le bon message. */
    protected function assertLance(string $classeAttendue, string $messageAttendu, callable $action): void
    {
        try {
            $action();
        } catch (Throwable $e) {
            $this->assertInstanceOf(
                $classeAttendue,
                $e,
                'Mauvais type d\'exception : ' . get_class($e) . ' (' . $e->getMessage() . ')'
            );
            $this->assertSame($messageAttendu, $e->getMessage());
            return;
        }
        $this->fail("Aucune exception lancée ($classeAttendue attendue)");
    }

    /** Vérifie que la base refuse $action avec le code SQLSTATE attendu (ex. 23514). */
    protected function assertRefuseParLaBase(string $etatSqlAttendu, callable $action): void
    {
        try {
            $action();
        } catch (PDOException $e) {
            $this->assertSame($etatSqlAttendu, (string) $e->getCode(), 'Mauvaise contrainte : ' . $e->getMessage());
            return;
        }
        $this->fail("La base aurait dû refuser l'opération (SQLSTATE $etatSqlAttendu)");
    }
}
