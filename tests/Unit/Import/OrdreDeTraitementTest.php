<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import;

use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Import\FichierLu;
use App\Import\OperationLue;
use App\Import\OrdreDeTraitement;
use App\Tests\Support\ClasseurExport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class OrdreDeTraitementTest extends TestCase
{
    protected function tearDown(): void
    {
        ClasseurExport::nettoyer();
    }

    /**
     * Chaque fichier : [étiquette, nom, date la plus ancienne, date la plus récente, contenu] ; sans date, le fichier n'a aucune opération.
     *
     * @return iterable<string, array{list<array{string, string, ?string, ?string, string}>, list<string>}>
     */
    public static function cas(): iterable
    {
        yield 'RG-54 — dates les plus récentes différentes : la plus ancienne d\'abord' => [
            [['2025', '2025.xlsx', '2025-01-10', '2025-12-15', 'a'], ['2024', '2024.xlsx', '2024-01-10', '2024-12-20', 'b']],
            ['2024', '2025'],
        ];
        yield 'RG-54 — même date la plus récente : le plus long historique d\'abord (Q3)' => [
            [['annee', 'annee.xlsx', '2025-01-10', '2025-12-15', 'a'], ['historique', 'historique.xlsx', '2021-01-05', '2025-12-15', 'b']],
            ['historique', 'annee'],
        ];
        yield 'RG-54 — fichier sans opération : traité en premier' => [
            [['plein', 'a.xlsx', '2020-01-01', '2020-06-01', 'a'], ['vide', 'z.xlsx', null, null, 'b']],
            ['vide', 'plein'],
        ];
        yield 'RG-54 — mêmes dates : ordre alphabétique sans tenir compte des majuscules' => [
            [['b', 'b.xlsx', '2022-01-01', '2022-02-01', 'a'], ['A', 'A.xlsx', '2022-01-01', '2022-02-01', 'b'], ['c', 'c.xlsx', '2022-01-01', '2022-02-01', 'c']],
            ['A', 'b', 'c'],
        ];
        yield 'RG-54 — mêmes dates, nom en majuscule après une minuscule : la casse est ignorée' => [
            [['B', 'B.xlsx', '2022-01-01', '2022-02-01', 'a'], ['a', 'a.xlsx', '2022-01-01', '2022-02-01', 'b']],
            ['a', 'B'],
        ];
        yield 'RG-54 — mêmes dates et même nom, contenus différents : ordre tiré du contenu' => [
            [['x', 'meme.xlsx', '2022-01-01', '2022-02-01', 'contenu un'], ['y', 'meme.xlsx', '2022-01-01', '2022-02-01', 'contenu deux']],
            hash('sha256', 'contenu un') < hash('sha256', 'contenu deux') ? ['x', 'y'] : ['y', 'x'],
        ];
        yield 'RG-54 — mêmes dates, même contenu, noms ne différant que par la casse : ordre fixe par octets' => [
            [['petit', 'a.xlsx', '2022-01-01', '2022-02-01', 'identique'], ['grand', 'A.xlsx', '2022-01-01', '2022-02-01', 'identique']],
            ['grand', 'petit'],
        ];
    }

    /**
     * @param list<array{string, string, ?string, ?string, string}> $fichiers
     * @param list<string>                                          $attendu  étiquettes dans l'ordre de traitement
     */
    #[DataProvider('cas')]
    #[TestDox('RG-54 — Ordre de traitement, identique quel que soit l\'ordre dans lequel les fichiers sont reçus')]
    public function testRG54Ordre(array $fichiers, array $attendu): void
    {
        $etiquettes = [];
        $lus = [];
        foreach ($fichiers as [$etiquette, $nom, $ancienne, $recente, $contenu]) {
            $chemin = ClasseurExport::fichierBrut($contenu, '.xlsx');
            $etiquettes[$chemin] = $etiquette;
            $lus[] = new FichierLu($chemin, $nom, TypeImport::Operations, self::operations($ancienne, $recente));
        }

        foreach (self::permutations($lus) as $recus) {
            $ordonnes = new OrdreDeTraitement()->ordonner($recus);

            self::assertSame($attendu, array_map(static fn (FichierLu $f): string => $etiquettes[$f->chemin], $ordonnes));
        }
    }

    #[TestDox('RG-54 — Les dates d\'un fichier viennent de toutes ses opérations')]
    public function testRG54DatesDuFichier(): void
    {
        $fichier = new FichierLu('x.xlsx', 'x.xlsx', TypeImport::Operations, [
            self::operation('2023-05-01'),
            self::operation('2021-01-05'),
            self::operation('2024-12-31'),
        ]);

        self::assertSame('2021-01-05', $fichier->plusAncienne?->format('Y-m-d'));
        self::assertSame('2024-12-31', $fichier->plusRecente?->format('Y-m-d'));
    }

    /**
     * @return list<OperationLue>
     */
    private static function operations(?string $ancienne, ?string $recente): array
    {
        return null === $ancienne || null === $recente ? [] : [self::operation($ancienne), self::operation($recente)];
    }

    private static function operation(string $date): OperationLue
    {
        return new OperationLue(2, TypeOperation::Achat, new \DateTimeImmutable($date), 'FR0000120578', 'Sanofi', null, null, null, null, null, null);
    }

    /**
     * @param list<FichierLu> $elements
     *
     * @return list<list<FichierLu>>
     */
    private static function permutations(array $elements): array
    {
        if (\count($elements) <= 1) {
            return [$elements];
        }

        $resultat = [];
        foreach ($elements as $i => $element) {
            $reste = $elements;
            unset($reste[$i]);
            foreach (self::permutations(array_values($reste)) as $suite) {
                $resultat[] = [$element, ...$suite];
            }
        }

        return $resultat;
    }
}
