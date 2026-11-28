<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Validation;
use App\ValidationException;
use PHPUnit\Framework\TestCase;


final class ValidationTest extends TestCase
{
    private const MSG_NOM_LONGUEUR = 'Le nom doit contenir entre 2 et 50 caractères.';
    private const MSG_NOM_CARACTERES = 'Le nom ne peut contenir que des lettres, espaces, tirets et apostrophes.';
    private const MSG_MATRICULE_FORMAT = 'Le matricule doit contenir 2 lettres suivies de 4 chiffres (ex. IN2025).';
    private const MSG_MATIERE_LONGUEUR = 'La matière doit contenir entre 2 et 50 caractères.';
    private const MSG_NOTE_BORNES = 'La note doit être comprise entre 0 et 20.';
    private const MSG_COEF_BORNES = 'Le coefficient doit être supérieur à 0 et inférieur ou égal à 10.';

    /** Vérifie que $action est refusée avec exactement le message attendu. */
    private function assertRefuse(callable $action, string $messageAttendu, string $cas): void
    {
        try {
            $action();
        } catch (ValidationException $e) {
            $this->assertSame($messageAttendu, $e->getMessage(), "Cas « $cas » : mauvais message");
            return;
        }
        $this->fail("Cas « $cas » : la saisie aurait dû être refusée");
    }

    // =====================================================================
    // RG-02 : nom
    // =====================================================================

    public function testNomValideEstConserve(): void
    {
        $cas = [
            'Awa Ngono' => 'Awa Ngono',
            "Jean-Marie O'Neil" => "Jean-Marie O'Neil",   // tiret et apostrophe
            'Éric' => 'Éric',                              // lettre accentuée
            'Li' => 'Li',                                  // limite basse : 2 caractères
            str_repeat('a', 50) => str_repeat('a', 50),    // limite haute : 50 caractères
        ];
        foreach ($cas as $saisie => $attendu) {
            $this->assertSame($attendu, Validation::nom($saisie), "Cas « $saisie »");
        }
    }

    public function testNomEstNettoyeDesEspacesAuxExtremites(): void
    {
        $this->assertSame('Awa Ngono', Validation::nom("   Awa Ngono \t"));
    }

    public function testNomVideEstRefuse(): void
    {
        foreach (['', '   ', "\t"] as $saisie) {
            $this->assertRefuse(fn () => Validation::nom($saisie), 'Le nom est obligatoire.', var_export($saisie, true));
        }
    }

    public function testNomTropCourtOuTropLongEstRefuse(): void
    {
        $this->assertRefuse(fn () => Validation::nom('A'), self::MSG_NOM_LONGUEUR, '1 caractère');
        $this->assertRefuse(fn () => Validation::nom(str_repeat('a', 51)), self::MSG_NOM_LONGUEUR, '51 caractères');
    }

    public function testNomAvecCaracteresInterditsEstRefuse(): void
    {
        $cas = ['Awa123', 'Awa@ngono', 'Awa_Ngono', '<b>Awa</b>', "Robert'); DROP TABLE etudiants;--", '-Awa', "'Awa"];
        foreach ($cas as $saisie) {
            $this->assertRefuse(fn () => Validation::nom($saisie), self::MSG_NOM_CARACTERES, $saisie);
        }
    }

    // =====================================================================
    // RG-03 : matricule
    // =====================================================================

    public function testMatriculeValideEstNormaliseEnMajuscules(): void
    {
        $cas = ['IN2025' => 'IN2025', 'in2025' => 'IN2025', ' in2025 ' => 'IN2025', 'zz0000' => 'ZZ0000', 'Ab1234' => 'AB1234'];
        foreach ($cas as $saisie => $attendu) {
            $this->assertSame($attendu, Validation::matricule((string) $saisie), "Cas « $saisie »");
        }
    }

    public function testMatriculeVideEstRefuse(): void
    {
        foreach (['', '   '] as $saisie) {
            $this->assertRefuse(fn () => Validation::matricule($saisie), 'Le matricule est obligatoire.', var_export($saisie, true));
        }
    }

    public function testMatriculeMalFormeEstRefuse(): void
    {
        $cas = [
            'I2025',      // une seule lettre
            'IN202',      // trois chiffres
            'IN20255',    // cinq chiffres
            'INN2025',    // trois lettres
            'IN202A',     // une lettre à la place d'un chiffre
            '2025IN',     // chiffres avant les lettres
            'IN 2025',    // espace au milieu
            'IN-2025',    // tiret
            'ÉN2025',     // lettre accentuée
            "IN2025'; --",
        ];
        foreach ($cas as $saisie) {
            $this->assertRefuse(fn () => Validation::matricule($saisie), self::MSG_MATRICULE_FORMAT, $saisie);
        }
    }

    // =====================================================================
    // RG-06 : matière
    // =====================================================================

    public function testMatiereValideEstNettoyee(): void
    {
        $this->assertSame('Algorithmique', Validation::matiere('  Algorithmique '));
        $this->assertSame('Bases de données', Validation::matiere('Bases de données'));
        $this->assertSame('SQ', Validation::matiere('SQ'));                                   // limite basse
        $this->assertSame(str_repeat('a', 50), Validation::matiere(str_repeat('a', 50)));     // limite haute
    }

    public function testMatiereVideEstRefusee(): void
    {
        foreach (['', '  '] as $saisie) {
            $this->assertRefuse(fn () => Validation::matiere($saisie), 'La matière est obligatoire.', var_export($saisie, true));
        }
    }

    public function testMatiereTropCourteOuTropLongueEstRefusee(): void
    {
        $this->assertRefuse(fn () => Validation::matiere('A'), self::MSG_MATIERE_LONGUEUR, '1 caractère');
        $this->assertRefuse(fn () => Validation::matiere(str_repeat('a', 51)), self::MSG_MATIERE_LONGUEUR, '51 caractères');
    }

    // =====================================================================
    // RG-04 : note
    // =====================================================================

    public function testNoteValideEstConvertieEnNombre(): void
    {
        $cas = [
            '0' => 0.0,        // limite basse
            '20' => 20.0,      // limite haute
            '0,01' => 0.01,    // juste au-dessus de la limite basse
            '19,99' => 19.99,  // juste en dessous de la limite haute
            '14' => 14.0,
            '14,5' => 14.5,    // virgule décimale
            '14.5' => 14.5,    // point décimal
            ' 12 ' => 12.0,    // espaces ignorés
        ];
        foreach ($cas as $saisie => $attendu) {
            $this->assertSame($attendu, Validation::note((string) $saisie), "Cas « $saisie »");
        }
    }

    public function testNoteHorsBornesEstRefusee(): void
    {
        foreach (['20,01', '20.01', '21', '100', '-0,01', '-1'] as $saisie) {
            $this->assertRefuse(fn () => Validation::note($saisie), self::MSG_NOTE_BORNES, $saisie);
        }
    }

    public function testNoteVideEstRefusee(): void
    {
        foreach (['', '   '] as $saisie) {
            $this->assertRefuse(fn () => Validation::note($saisie), 'La note est obligatoire.', var_export($saisie, true));
        }
    }

    public function testNoteNonNumeriqueEstRefusee(): void
    {
        $cas = ['abc', '12a', '1e1', '14,5,3', '14..5', ',5', '.5', '+12', '--5', 'quatorze'];
        foreach ($cas as $saisie) {
            $this->assertRefuse(fn () => Validation::note($saisie), 'La note doit être un nombre.', $saisie);
        }
    }

    // =====================================================================
    // RG-05 : coefficient
    // =====================================================================

    public function testCoefficientValideEstConvertiEnNombre(): void
    {
        $cas = ['0,01' => 0.01, '1' => 1.0, '2,5' => 2.5, '10' => 10.0, '9,99' => 9.99];
        foreach ($cas as $saisie => $attendu) {
            $this->assertSame($attendu, Validation::coefficient((string) $saisie), "Cas « $saisie »");
        }
    }

    public function testCoefficientHorsBornesEstRefuse(): void
    {
        foreach (['0', '0,00', '-1', '10,01', '11', '100'] as $saisie) {
            $this->assertRefuse(fn () => Validation::coefficient($saisie), self::MSG_COEF_BORNES, $saisie);
        }
    }

    public function testCoefficientVideEstRefuse(): void
    {
        foreach (['', '  '] as $saisie) {
            $this->assertRefuse(fn () => Validation::coefficient($saisie), 'Le coefficient est obligatoire.', var_export($saisie, true));
        }
    }

    public function testCoefficientNonNumeriqueEstRefuse(): void
    {
        foreach (['x', '1,0,0', '2e1', 'deux'] as $saisie) {
            $this->assertRefuse(fn () => Validation::coefficient($saisie), 'Le coefficient doit être un nombre.', $saisie);
        }
    }

    // =====================================================================
    // Contrat général
    // =====================================================================

    public function testLesRefusLancentUneValidationException(): void
    {
        $this->expectException(ValidationException::class);
        Validation::note('abc');
    }

    public function testNoteEtCoefficientRenvoientDesNombresDecimaux(): void
    {
        $this->assertIsFloat(Validation::note('14'));
        $this->assertIsFloat(Validation::coefficient('2'));
    }
}
