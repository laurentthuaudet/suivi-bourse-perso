<?php

declare(strict_types=1);

namespace App\Tests\Unit\Enum;

use App\Entity\Operation;
use App\Entity\OperationIgnoree;
use App\Enum\FamilleOperation;
use App\Enum\TypeOperation;
use Doctrine\ORM\Mapping\Column;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class TypeOperationTest extends TestCase
{
    #[TestDox('RG-215 / RG-216 / RG-221 — Famille, libellé exact')]
    #[DataProvider('types')]
    public function testRG221FamilleLibelleEtValeur(TypeOperation $type, FamilleOperation $famille, string $libelle): void
    {
        self::assertSame($famille, $type->famille());
        self::assertSame($libelle, $type->libelle());
    }

    /**
     * @param class-string $entite
     */
    #[TestDox('RG-216 — Chaque valeur tient dans la colonne « type » des opérations, sans migration')]
    #[TestWith([Operation::class])]
    #[TestWith([OperationIgnoree::class])]
    public function testRG216ValeursDansLaColonne(string $entite): void
    {
        $longueur = new \ReflectionProperty($entite, 'type')->getAttributes(Column::class)[0]->newInstance()->length;

        foreach (TypeOperation::cases() as $type) {
            self::assertLessThanOrEqual($longueur, \strlen($type->value), $type->value);
        }
    }

    /**
     * @return iterable<string, array{TypeOperation, FamilleOperation, string}>
     */
    public static function types(): iterable
    {
        $argent = FamilleOperation::SommePercue;
        $titres = FamilleOperation::EvenementDeTitres;

        yield 'achat' => [TypeOperation::Achat, FamilleOperation::Acquisition, 'Achat'];
        yield 'transfert entrant' => [TypeOperation::TransfertEntrant, FamilleOperation::Acquisition, 'Transfert entrant'];
        yield 'vente' => [TypeOperation::Vente, FamilleOperation::Vente, 'Vente'];
        yield 'dividende' => [TypeOperation::Dividende, $argent, 'Dividende'];
        yield 'réinvestissement' => [TypeOperation::ReinvestissementDividendes, $argent, 'Réinvestissement de dividendes'];
        yield 'dividende optionnel' => [TypeOperation::DividendeOptionnel, $argent, 'Dividende optionnel'];
        yield 'contre-passation de dividende' => [TypeOperation::ContrePassationDividende, $argent, 'Dividende en espèces - Contre-passation'];
        yield 'remboursement de prime' => [TypeOperation::RemboursementPrime, $argent, 'Remboursement de prime d\'émission'];
        yield 'remboursement de capital' => [TypeOperation::RemboursementCapital, $argent, 'Remboursement de capital'];
        yield 'division' => [TypeOperation::Division, FamilleOperation::Division, 'Division d\'actions'];
        yield 'fusion' => [TypeOperation::Fusion, $titres, 'Fusion'];
        yield 'regroupement' => [TypeOperation::Regroupement, $titres, 'Regroupement d\'actions'];
        yield 'scission' => [TypeOperation::Scission, $titres, 'Scission ou distribution de BSA'];
        yield 'contre-passation de scission' => [TypeOperation::ContrePassationScission, $titres, 'Scission ou distribution de BSA - Contre-passation'];
        yield 'actions gratuites' => [TypeOperation::ActionsGratuites, $titres, 'Émission d\'actions gratuites'];
        yield 'change' => [TypeOperation::Change, $titres, 'Change'];
        yield 'place boursière' => [TypeOperation::PlaceBoursiere, $titres, 'Place boursière'];
    }

    #[TestDox('RG-04 — Types des opérations sur titres : tout sauf achat, vente et transfert entrant')]
    public function testRG04TypesSurTitres(): void
    {
        $attendus = array_values(array_filter(TypeOperation::cases(), static fn (TypeOperation $t): bool => !\in_array($t, [TypeOperation::Achat, TypeOperation::Vente, TypeOperation::TransfertEntrant], true)));

        self::assertSame($attendus, TypeOperation::surTitres());
    }
}
