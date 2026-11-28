<?php
declare(strict_types=1);

namespace Tests\Integration;

use Tests\Support\DatabaseTestCase;

/**
 * Tests des contraintes de la base (ENF-02), en CONTOURNANT le service :
 * même si l'application avait un bug, PostgreSQL protégerait les données.
 * Codes SQLSTATE : 23514 = CHECK, 23505 = UNIQUE, 23503 = clé étrangère, 23502 = NOT NULL.
 */
final class ContraintesBaseTest extends DatabaseTestCase
{
    private function insererEtudiant(string $matricule = 'IN2025', string $nom = 'Awa Ngono'): int
    {
        $st = $this->pdo->prepare('INSERT INTO etudiants (matricule, nom) VALUES (?, ?) RETURNING id');
        $st->execute([$matricule, $nom]);
        return (int) $st->fetchColumn();
    }

    private function insererNote(int $etudiantId, string $matiere, float $valeur, float $coefficient): void
    {
        $this->pdo->prepare('INSERT INTO notes (etudiant_id, matiere, valeur, coefficient) VALUES (?, ?, ?, ?)')
            ->execute([$etudiantId, $matiere, $valeur, $coefficient]);
    }

    // ---------- note : 0 <= valeur <= 20 ----------

    public function testLaBaseAccepteLesNotesLimites(): void
    {
        $id = $this->insererEtudiant();
        $this->insererNote($id, 'Maths', 0, 1);
        $this->insererNote($id, 'Maths', 20, 1);

        $this->assertSame(2, $this->compter('notes'));
    }

    public function testLaBaseRefuseUneNoteAuDessusDe20(): void
    {
        $id = $this->insererEtudiant();

        $this->assertRefuseParLaBase('23514', fn () => $this->insererNote($id, 'Maths', 20.01, 1));
        $this->assertRefuseParLaBase('23514', fn () => $this->insererNote($id, 'Maths', 25, 1));
        $this->assertSame(0, $this->compter('notes'));
    }

    public function testLaBaseRefuseUneNoteNegative(): void
    {
        $id = $this->insererEtudiant();

        $this->assertRefuseParLaBase('23514', fn () => $this->insererNote($id, 'Maths', -0.01, 1));
    }

    // ---------- coefficient : 0 < coefficient <= 10 ----------

    public function testLaBaseAccepteLesCoefficientsLimites(): void
    {
        $id = $this->insererEtudiant();
        $this->insererNote($id, 'Maths', 10, 0.01);
        $this->insererNote($id, 'Maths', 10, 10);

        $this->assertSame(2, $this->compter('notes'));
    }

    public function testLaBaseRefuseUnCoefficientNulOuTropGrand(): void
    {
        $id = $this->insererEtudiant();

        $this->assertRefuseParLaBase('23514', fn () => $this->insererNote($id, 'Maths', 10, 0));
        $this->assertRefuseParLaBase('23514', fn () => $this->insererNote($id, 'Maths', 10, 10.01));
        $this->assertRefuseParLaBase('23514', fn () => $this->insererNote($id, 'Maths', 10, -1));
    }

    // ---------- clé étrangère, unicité, formats ----------

    public function testLaBaseRefuseUneNoteSansEtudiant(): void
    {
        $this->assertRefuseParLaBase('23503', fn () => $this->insererNote(99999, 'Maths', 10, 1));
    }

    public function testLaBaseRefuseUnMatriculeEnDoublon(): void
    {
        $this->insererEtudiant('IN2025');

        $this->assertRefuseParLaBase('23505', fn () => $this->insererEtudiant('IN2025', 'Autre Nom'));
        $this->assertSame(1, $this->compter('etudiants'));
    }

    public function testLaBaseRefuseUnMatriculeMalForme(): void
    {
        foreach (['X1', 'in2025', 'IN202A', '2025IN'] as $matricule) {
            $this->assertRefuseParLaBase('23514', fn () => $this->insererEtudiant($matricule));
        }
        $this->assertSame(0, $this->compter('etudiants'));
    }

    public function testLaBaseRefuseUnMatriculeTropLong(): void
    {
        // 7 caractères : arrêté par la taille de la colonne VARCHAR(6) (SQLSTATE 22001),
        // avant même la vérification du format.
        $this->assertRefuseParLaBase('22001', fn () => $this->insererEtudiant('IN20255'));
        $this->assertSame(0, $this->compter('etudiants'));
    }

    public function testLaBaseRefuseUnNomTropCourt(): void
    {
        $this->assertRefuseParLaBase('23514', fn () => $this->insererEtudiant('IN2025', 'A'));
    }

    public function testLaBaseRefuseUneMatiereVideOuAbsente(): void
    {
        $id = $this->insererEtudiant();

        $this->assertRefuseParLaBase('23514', fn () => $this->insererNote($id, 'A', 10, 1));
        $this->assertRefuseParLaBase('23502', function () use ($id): void {
            $this->pdo->prepare('INSERT INTO notes (etudiant_id, matiere, valeur, coefficient) VALUES (?, NULL, 10, 1)')
                ->execute([$id]);
        });
    }

    // ---------- cascade ----------

    public function testSupprimerUnEtudiantSupprimeSesNotes(): void
    {
        $id = $this->insererEtudiant();
        $this->insererNote($id, 'Maths', 10, 1);
        $this->insererNote($id, 'Physique', 12, 2);
        $this->assertSame(2, $this->compter('notes'));

        $this->pdo->prepare('DELETE FROM etudiants WHERE id = ?')->execute([$id]);

        $this->assertSame(0, $this->compter('notes'));
    }
}
