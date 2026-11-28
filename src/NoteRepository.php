<?php
declare(strict_types=1);

namespace App;

use PDO;

/** Requêtes préparées sur la table notes (ENF-01). */
final class NoteRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function ajouter(int $etudiantId, string $matiere, float $valeur, float $coefficient): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO notes (etudiant_id, matiere, valeur, coefficient) VALUES (?, ?, ?, ?) RETURNING id'
        );
        $st->execute([$etudiantId, $matiere, $valeur, $coefficient]);
        return (int) $st->fetchColumn();
    }

    /** @return array<int, array{id: int, matiere: string, valeur: float, coefficient: float}> */
    public function pourEtudiant(int $etudiantId): array
    {
        $st = $this->pdo->prepare(
            'SELECT id, matiere, valeur, coefficient FROM notes WHERE etudiant_id = ? ORDER BY id'
        );
        $st->execute([$etudiantId]);
        return array_map(static fn (array $l): array => [
            'id'          => (int) $l['id'],
            'matiere'     => $l['matiere'],
            'valeur'      => (float) $l['valeur'],
            'coefficient' => (float) $l['coefficient'],
        ], $st->fetchAll());
    }

    public function supprimer(int $etudiantId, int $noteId): bool
    {
        $st = $this->pdo->prepare('DELETE FROM notes WHERE id = ? AND etudiant_id = ?');
        $st->execute([$noteId, $etudiantId]);
        return $st->rowCount() > 0;
    }
}
