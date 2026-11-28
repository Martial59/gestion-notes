<?php
declare(strict_types=1);

namespace App;

use PDO;

/** Service métier : combine validation, règles et accès aux données. */
final class GestionNotes
{
    private EtudiantRepository $etudiants;
    private NoteRepository $notes;

    public function __construct(PDO $pdo)
    {
        $this->etudiants = new EtudiantRepository($pdo);
        $this->notes = new NoteRepository($pdo);
    }

    /** EX-01 / EX-02 */
    public function creerEtudiant(string $nom, string $matricule): int
    {
        $nom = Validation::nom($nom);
        $matricule = Validation::matricule($matricule);
        return $this->etudiants->creer($matricule, $nom);
    }

    /** EX-03 */
    public function listerEtudiants(): array
    {
        return $this->etudiants->tous();
    }

    /** EX-06 / EX-08 */
    public function ficheEtudiant(int $etudiantId): array
    {
        $etudiant = $this->etudiants->trouver($etudiantId);
        if ($etudiant === null) {
            throw new NotFoundException('Étudiant introuvable.');
        }
        $notes = $this->notes->pourEtudiant($etudiantId);
        $moyenne = Calcul::moyennePonderee($notes);
        return [
            'etudiant' => $etudiant,
            'notes'    => $notes,
            'moyenne'  => $moyenne,
            'mention'  => $moyenne === null ? null : Calcul::mention($moyenne),
        ];
    }

    /** EX-04 / EX-05 */
    public function ajouterNote(int $etudiantId, string $matiere, string $note, string $coefficient): int
    {
        if ($this->etudiants->trouver($etudiantId) === null) {
            throw new NotFoundException('Étudiant introuvable.');
        }
        return $this->notes->ajouter(
            $etudiantId,
            Validation::matiere($matiere),
            Validation::note($note),
            Validation::coefficient($coefficient)
        );
    }

    /** EX-07 */
    public function supprimerNote(int $etudiantId, int $noteId): void
    {
        if (!$this->notes->supprimer($etudiantId, $noteId)) {
            throw new NotFoundException('Note introuvable.');
        }
    }
}
