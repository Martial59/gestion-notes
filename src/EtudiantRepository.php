<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

/** Requêtes préparées sur la table etudiants (ENF-01). */
final class EtudiantRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function creer(string $matricule, string $nom): int
    {
        try {
            $st = $this->pdo->prepare(
                'INSERT INTO etudiants (matricule, nom) VALUES (?, ?) RETURNING id'
            );
            $st->execute([$matricule, $nom]);
        } catch (PDOException $e) {
            // SQLSTATE 23505 = violation de contrainte d'unicité (PostgreSQL)
            if ($e->getCode() === '23505') {
                throw new DoublonException('Ce matricule existe déjà.');
            }
            throw $e;
        }
        return (int) $st->fetchColumn();
    }

    /** @return array{id: int, matricule: string, nom: string}|null */
    public function trouver(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT id, matricule, nom FROM etudiants WHERE id = ?');
        $st->execute([$id]);
        $ligne = $st->fetch();
        if ($ligne === false) {
            return null;
        }
        $ligne['id'] = (int) $ligne['id'];
        return $ligne;
    }

    /** @return array<int, array{id: int, matricule: string, nom: string, nb_notes: int}> */
    public function tous(): array
    {
        $st = $this->pdo->query(
            'SELECT e.id, e.matricule, e.nom, COUNT(n.id) AS nb_notes
               FROM etudiants e LEFT JOIN notes n ON n.etudiant_id = e.id
              GROUP BY e.id, e.matricule, e.nom
              ORDER BY LOWER(e.nom), e.id'
        );
        return array_map(static function (array $l): array {
            $l['id'] = (int) $l['id'];
            $l['nb_notes'] = (int) $l['nb_notes'];
            return $l;
        }, $st->fetchAll());
    }
}
