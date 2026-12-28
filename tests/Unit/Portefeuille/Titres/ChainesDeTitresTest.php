<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Titres;

use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Titres d'une ligne, ordre de ses opérations, titres proposés et événements en attente (RG-223, RG-226, RG-228, RG-230).
 */
final class ChainesDeTitresTest extends TestCase
{
    private Ligne $a;

    private Ligne $b;

    private Ligne $c;

    private Ligne $d;

    private EffetTitres $aVersB;

    private EffetTitres $bVersC;

    protected function setUp(): void
    {
        $this->a = F::ligne('Zeta', 'FR0000000001');
        $this->b = F::ligne('Beta', 'FR0000000002');
        $this->c = F::ligne('Gamma', 'FR0000000003');
        $this->d = F::ligne('Delta', 'FR0000000004');
        $this->aVersB = self::rattachement($this->a, $this->b, '2024-01-02');
        $this->bVersC = self::rattachement($this->b, $this->c, '2024-02-02');
    }

    #[TestDox('RG-228 — Une chaîne de trois titres fait une seule ligne, celle du dernier')]
    public function testRG228Chaine(): void
    {
        $chaines = new ChainesDeTitres([$this->aVersB, $this->bVersC]);

        self::assertSame($this->c, $chaines->racine($this->a));
        self::assertSame($this->c, $chaines->racine($this->b));
        self::assertSame($this->d, $chaines->racine($this->d));
        self::assertSame([$this->a, $this->b, $this->c], $chaines->titres($this->c));
        self::assertSame([$this->d], $chaines->titres($this->d));
    }

    #[TestDox('RG-230 — Opérations de même date : l\'ancien titre le plus lointain d\'abord ; RG-228 — anciens titres de la ligne')]
    public function testRG230OrdreDesOperations(): void
    {
        $chaines = new ChainesDeTitres([$this->aVersB, $this->bVersC]);
        $deC = F::achat($this->c, '2023-01-02', '1', '-1');
        $deB = F::achat($this->b, '2023-01-02', '1', '-1');
        $deA = F::achat($this->a, '2023-01-02', '1', '-1');
        $avant = F::achat($this->c, '2022-01-02', '1', '-1');

        $ligne = $chaines->operationsLigne($this->c, [$avant, $deC, $deB, $deA]);

        self::assertSame([$avant, $deA, $deB, $deC], $ligne->toutes);
        self::assertSame([$this->a, $this->b], $ligne->anciensTitres);
    }

    #[TestDox('RG-226 — Titres proposés par nom puis code ISIN, sans le titre lui-même ni les titres déjà rattachés')]
    public function testRG226CiblesPossibles(): void
    {
        $titres = [$this->a, $this->b, $this->c, $this->d];
        $chaines = new ChainesDeTitres([$this->aVersB]);

        self::assertSame([$this->d, $this->c], $chaines->ciblesPossibles($this->b, $titres));
        self::assertSame([], $chaines->ciblesPossibles($this->a, $titres));
    }

    #[TestDox('RG-243 — En modification, le titre actuel reste proposé, même devenu un ancien titre')]
    public function testRG243CiblesEnModification(): void
    {
        $titres = [$this->a, $this->b, $this->c, $this->d];
        $chaines = new ChainesDeTitres([$this->aVersB, $this->bVersC]);

        self::assertSame([$this->b, $this->d, $this->c], $chaines->ciblesPossibles($this->a, $titres, $this->aVersB));
    }

    #[TestDox('RG-223 — En attente : ni exclu, ni traité, ni pourvu d\'un effet (scénario « Deux événements dont un traité »)')]
    public function testRG223EnAttente(): void
    {
        $attente = self::evenement($this->d, TypeOperation::Regroupement);
        $traite = F::traite(self::evenement($this->d, TypeOperation::PlaceBoursiere));
        $pourvu = self::evenement($this->d, TypeOperation::Fusion);
        $exclu = F::exclue(self::evenement($this->d, TypeOperation::Change));
        $chaines = new ChainesDeTitres([EffetTitres::deLEvenement($pourvu, null, F::nombre('1'), F::nombre('1'))]);

        self::assertSame(1, $chaines->operationsLigne($this->d, [$attente, $traite, $pourvu, $exclu])->nombreEvenementsDeTitres);
    }

    private static function rattachement(Ligne $ancien, Ligne $cible, string $date): EffetTitres
    {
        return EffetTitres::rattachement($ancien, $cible, new \DateTimeImmutable($date), F::nombre('1'), F::nombre('1'));
    }

    private static function evenement(Ligne $titre, TypeOperation $type): Operation
    {
        return F::operation($titre, $type, '2024-03-01', null, null);
    }
}
