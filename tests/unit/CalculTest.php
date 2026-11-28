<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Calcul;
use PHPUnit\Framework\TestCase;


final class CalculTest extends TestCase
{
    // ---------- RG-07 : moyenne pondérée ----------

    public function testAucuneNoteDonnePasDeMoyenne(): void
    {
        $this->assertNull(Calcul::moyennePonderee([]));
    }

    public function testMoyenneDuScenarioNominal(): void
    {
        // (14 x 2 + 15 x 1) / 3 = 14,333... arrondi à 14,33
        $notes = [
            ['valeur' => 14, 'coefficient' => 2],
            ['valeur' => 15, 'coefficient' => 1],
        ];
        $this->assertSame(14.33, Calcul::moyennePonderee($notes));
    }

    public function testUneSeuleNoteDonneCetteNote(): void
    {
        $this->assertSame(12.5, Calcul::moyennePonderee([['valeur' => 12.5, 'coefficient' => 3]]));
    }

    public function testLeCoefficientPondereLesNotes(): void
    {
        // (10 x 1 + 14 x 3) / 4 = 13 : la note au coefficient 3 pèse plus
        $notes = [
            ['valeur' => 10, 'coefficient' => 1],
            ['valeur' => 14, 'coefficient' => 3],
        ];
        $this->assertSame(13.0, Calcul::moyennePonderee($notes));
    }

    public function testMoyenneArrondieADeuxDecimales(): void
    {
        // (10 + 10 + 11) / 3 = 10,333... -> 10,33
        $notes = [
            ['valeur' => 10, 'coefficient' => 1],
            ['valeur' => 10, 'coefficient' => 1],
            ['valeur' => 11, 'coefficient' => 1],
        ];
        $this->assertSame(10.33, Calcul::moyennePonderee($notes));
    }

    public function testNotesExtremes(): void
    {
        $this->assertSame(0.0, Calcul::moyennePonderee([['valeur' => 0, 'coefficient' => 2]]));
        $this->assertSame(20.0, Calcul::moyennePonderee([['valeur' => 20, 'coefficient' => 2]]));
    }

    public function testCoefficientDecimal(): void
    {
        // (10 x 0,5 + 20 x 1,5) / 2 = 17,5
        $notes = [
            ['valeur' => 10, 'coefficient' => 0.5],
            ['valeur' => 20, 'coefficient' => 1.5],
        ];
        $this->assertSame(17.5, Calcul::moyennePonderee($notes));
    }

    // ---------- RG-08 : mentions (valeurs limites de chaque tranche) ----------

    public function testMentionAjourne(): void
    {
        $this->assertSame('Ajourné', Calcul::mention(0.0));
        $this->assertSame('Ajourné', Calcul::mention(9.99));
    }

    public function testMentionPassable(): void
    {
        $this->assertSame('Passable', Calcul::mention(10.0));
        $this->assertSame('Passable', Calcul::mention(11.99));
    }

    public function testMentionAssezBien(): void
    {
        $this->assertSame('Assez bien', Calcul::mention(12.0));
        $this->assertSame('Assez bien', Calcul::mention(13.99));
    }

    public function testMentionBien(): void
    {
        $this->assertSame('Bien', Calcul::mention(14.0));
        $this->assertSame('Bien', Calcul::mention(15.99));
    }

    public function testMentionTresBien(): void
    {
        $this->assertSame('Très bien', Calcul::mention(16.0));
        $this->assertSame('Très bien', Calcul::mention(20.0));
    }
}
