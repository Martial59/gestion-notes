<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\DoublonException;
use App\NotFoundException;
use App\ValidationException;
use Tests\Support\DatabaseTestCase;

/**
 * Tests d'intégration : service GestionNotes + repositories + vraie base PostgreSQL (gestion_notes_test).
 * Exigences visées : EX-01 à EX-08, ENF-01.
 */
final class GestionNotesTest extends DatabaseTestCase
{
    private function creerAwa(): int
    {
        return $this->service->creerEtudiant('Awa Ngono', 'IN2025');
    }

    // ---------- EX-01 / EX-02 : créer un étudiant ----------

    public function testCreerUnEtudiantRenvoieUnIdentifiantEtEnregistreEnBase(): void
    {
        $id = $this->creerAwa();

        $this->assertGreaterThan(0, $id);
        $this->assertSame(1, $this->compter('etudiants'));
    }

    public function testLeMatriculeEstStockeEnMajusculesEnBase(): void
    {
        $this->service->creerEtudiant('Awa Ngono', 'in2025');

        $stocke = $this->pdo->query('SELECT matricule FROM etudiants')->fetchColumn();
        $this->assertSame('IN2025', $stocke);
    }

    public function testUnMatriculeEnDoublonEstRefuseSansRienCreer(): void
    {
        $this->creerAwa();

        $this->assertLance(DoublonException::class, 'Ce matricule existe déjà.', function (): void {
            $this->service->creerEtudiant('Autre Nom', 'IN2025');
        });
        $this->assertSame(1, $this->compter('etudiants'));
    }

    public function testLeDoublonEstDetecteMemeEnMinuscules(): void
    {
        $this->creerAwa();

        $this->assertLance(DoublonException::class, 'Ce matricule existe déjà.', function (): void {
            $this->service->creerEtudiant('Autre Nom', 'in2025');
        });
    }

    public function testUneSaisieInvalideNeCreeRien(): void
    {
        $this->assertLance(ValidationException::class, 'Le nom est obligatoire.', function (): void {
            $this->service->creerEtudiant('', 'IN2026');
        });
        $this->assertLance(
            ValidationException::class,
            'Le matricule doit contenir 2 lettres suivies de 4 chiffres (ex. IN2025).',
            function (): void {
                $this->service->creerEtudiant('Brice', 'I2026');
            }
        );
        $this->assertSame(0, $this->compter('etudiants'));
    }

    // ---------- EX-03 : lister ----------

    public function testLaListeEstVideAuDepart(): void
    {
        $this->assertSame([], $this->service->listerEtudiants());
    }

    public function testLaListeEstTrieeSansTenirCompteDeLaCasse(): void
    {
        $this->service->creerEtudiant('Carine Fotso', 'IN2027');
        $this->service->creerEtudiant('brice Tchoumi', 'IN2026');
        $this->service->creerEtudiant('Awa Ngono', 'IN2025');

        $noms = array_column($this->service->listerEtudiants(), 'nom');

        $this->assertSame(['Awa Ngono', 'brice Tchoumi', 'Carine Fotso'], $noms);
    }

    public function testLaListeIndiqueLeNombreDeNotesDeChaqueEtudiant(): void
    {
        $awa = $this->creerAwa();
        $brice = $this->service->creerEtudiant('Brice Tchoumi', 'IN2026');
        $this->service->ajouterNote($awa, 'Algorithmique', '14', '2');
        $this->service->ajouterNote($awa, 'Bases de données', '15', '1');

        $parMatricule = array_column($this->service->listerEtudiants(), 'nb_notes', 'matricule');

        $this->assertSame(2, $parMatricule['IN2025']);
        $this->assertSame(0, $parMatricule['IN2026']);
        $this->assertGreaterThan(0, $brice);
    }

    // ---------- EX-04 / EX-06 : notes, moyenne, mention ----------

    public function testScenarioNominalMoyenne1433MentionBien(): void
    {
        $id = $this->creerAwa();
        $this->service->ajouterNote($id, 'Algorithmique', '14', '2');
        $this->service->ajouterNote($id, 'Bases de données', '15', '1');

        $fiche = $this->service->ficheEtudiant($id);

        $this->assertCount(2, $fiche['notes']);
        $this->assertSame(14.33, $fiche['moyenne']);
        $this->assertSame('Bien', $fiche['mention']);
        $this->assertSame('Awa Ngono', $fiche['etudiant']['nom']);
    }

    public function testUneFicheSansNoteNAPasDeMoyenne(): void
    {
        $fiche = $this->service->ficheEtudiant($this->creerAwa());

        $this->assertSame([], $fiche['notes']);
        $this->assertNull($fiche['moyenne']);
        $this->assertNull($fiche['mention']);
    }

    public function testUneMatiereAccentueeEstRelueSansAlteration(): void
    {
        $id = $this->creerAwa();
        $this->service->ajouterNote($id, 'Bases de données', '12', '1');

        $this->assertSame('Bases de données', $this->service->ficheEtudiant($id)['notes'][0]['matiere']);
    }

    public function testLaVirguleDecimaleEstStockeeEnNombre(): void
    {
        $id = $this->creerAwa();
        $this->service->ajouterNote($id, 'Maths', '14,5', '1');

        $this->assertSame(14.5, $this->service->ficheEtudiant($id)['notes'][0]['valeur']);
    }

    public function testLesNotesDeDeuxEtudiantsRestentSeparees(): void
    {
        $awa = $this->creerAwa();
        $brice = $this->service->creerEtudiant('Brice Tchoumi', 'IN2026');
        $this->service->ajouterNote($awa, 'Maths', '20', '1');
        $this->service->ajouterNote($brice, 'Maths', '4', '1');

        $this->assertSame(20.0, $this->service->ficheEtudiant($awa)['moyenne']);
        $this->assertSame(4.0, $this->service->ficheEtudiant($brice)['moyenne']);
        $this->assertSame('Ajourné', $this->service->ficheEtudiant($brice)['mention']);
    }

    // ---------- EX-05 : notes refusées ----------

    public function testUneNoteInvalideNeCreeAucuneLigne(): void
    {
        $id = $this->creerAwa();
        $refus = [['20,01', '1'], ['10', '0'], ['abc', '1'], ['', '1'], ['10', '10,01']];

        foreach ($refus as [$note, $coef]) {
            $this->assertLance(
                ValidationException::class,
                $this->messageAttendu($note, $coef),
                function () use ($id, $note, $coef): void {
                    $this->service->ajouterNote($id, 'Maths', $note, $coef);
                }
            );
        }
        $this->assertSame(0, $this->compter('notes'));
    }

    private function messageAttendu(string $note, string $coef): string
    {
        return match (true) {
            $note === '' => 'La note est obligatoire.',
            $note === 'abc' => 'La note doit être un nombre.',
            $note === '20,01' => 'La note doit être comprise entre 0 et 20.',
            default => 'Le coefficient doit être supérieur à 0 et inférieur ou égal à 10.',
        };
    }

    // ---------- EX-07 : supprimer une note ----------

    public function testSupprimerUneNoteRecalculeLaMoyenne(): void
    {
        $id = $this->creerAwa();
        $this->service->ajouterNote($id, 'Algorithmique', '14', '2');
        $this->service->ajouterNote($id, 'Bases de données', '15', '1');
        $premiere = $this->service->ficheEtudiant($id)['notes'][0]['id'];

        $this->service->supprimerNote($id, $premiere);

        $fiche = $this->service->ficheEtudiant($id);
        $this->assertCount(1, $fiche['notes']);
        $this->assertSame(15.0, $fiche['moyenne']);
        $this->assertSame('Bien', $fiche['mention']);
    }

    public function testSupprimerLaDerniereNoteSupprimeLaMoyenne(): void
    {
        $id = $this->creerAwa();
        $this->service->ajouterNote($id, 'Maths', '10', '1');
        $note = $this->service->ficheEtudiant($id)['notes'][0]['id'];

        $this->service->supprimerNote($id, $note);

        $this->assertNull($this->service->ficheEtudiant($id)['moyenne']);
    }

    public function testOnNePeutPasSupprimerLaNoteDUnAutreEtudiant(): void
    {
        $awa = $this->creerAwa();
        $brice = $this->service->creerEtudiant('Brice Tchoumi', 'IN2026');
        $this->service->ajouterNote($awa, 'Maths', '10', '1');
        $noteDAwa = $this->service->ficheEtudiant($awa)['notes'][0]['id'];

        $this->assertLance(NotFoundException::class, 'Note introuvable.', function () use ($brice, $noteDAwa): void {
            $this->service->supprimerNote($brice, $noteDAwa);
        });
        $this->assertSame(1, $this->compter('notes'), 'La note d\'Awa ne doit pas avoir été supprimée');
    }

    // ---------- EX-08 : inexistants ----------

    public function testLaFicheDUnEtudiantInexistantEstIntrouvable(): void
    {
        $this->assertLance(NotFoundException::class, 'Étudiant introuvable.', function (): void {
            $this->service->ficheEtudiant(99999);
        });
    }

    public function testAjouterUneNotePourUnEtudiantInexistantEstRefuse(): void
    {
        $this->assertLance(NotFoundException::class, 'Étudiant introuvable.', function (): void {
            $this->service->ajouterNote(99999, 'Maths', '10', '1');
        });
        $this->assertSame(0, $this->compter('notes'));
    }

    public function testSupprimerUneNoteInexistanteEstRefuse(): void
    {
        $id = $this->creerAwa();

        $this->assertLance(NotFoundException::class, 'Note introuvable.', function () use ($id): void {
            $this->service->supprimerNote($id, 99999);
        });
    }

    // ---------- ENF-01 : sécurité (injection SQL) ----------

    public function testUneInjectionSqlDansLeNomEstRefusee(): void
    {
        $this->assertLance(
            ValidationException::class,
            'Le nom ne peut contenir que des lettres, espaces, tirets et apostrophes.',
            function (): void {
                $this->service->creerEtudiant("Robert'); DROP TABLE etudiants;--", 'IN9999');
            }
        );
        $this->assertSame(0, $this->compter('etudiants'));
    }

    public function testUneInjectionSqlDansLaMatiereEstStockeeCommeSimpleTexte(): void
    {
        $id = $this->creerAwa();
        $piege = "x');DROP TABLE notes;--";

        $this->service->ajouterNote($id, $piege, '10', '1');

        $this->assertSame($piege, $this->service->ficheEtudiant($id)['notes'][0]['matiere']);
        $this->assertSame(1, $this->compter('notes'), 'La table notes doit toujours exister');
    }
}
