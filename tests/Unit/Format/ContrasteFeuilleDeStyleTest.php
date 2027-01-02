<?php

declare(strict_types=1);

namespace App\Tests\Unit\Format;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Contrastes des barres et des pastilles de la page « Lignes », calculés sur les couleurs de la feuille de style dans les trois blocs qui les
 * fixent (clair, « Sombre » choisi, appareil sombre) ; le rendu réel est mesuré par les tests navigateur.
 */
final class ContrasteFeuilleDeStyleTest extends TestCase
{
    /** @var array<string, string> début de chaque bloc de couleurs dans la feuille */
    private const array BLOCS = [
        'thème clair' => ':root {',
        'thème sombre choisi' => ':root[data-theme="sombre"] {',
        'appareil sombre' => ':root:not([data-theme="clair"]) {',
    ];

    #[TestDox('RG-68 — Texte des pastilles (initiales et gain) : 4,5 pour 1 avec son fond')]
    #[DataProvider('blocs')]
    public function testRG68TexteDesPastilles(string $debut): void
    {
        $couleurs = self::couleurs($debut);
        $paires = [
            'gain positif' => ['positif', 'succes-fond'],
            'gain négatif' => ['negatif', 'erreur-fond'],
            'gain neutre' => ['texte', 'bordure'],
        ];
        for ($i = 1; $i <= 6; ++$i) {
            $paires['initiales '.$i] = ['initiales-'.$i.'-texte', 'initiales-'.$i];
        }

        foreach ($paires as $nom => [$texte, $fond]) {
            self::assertGreaterThanOrEqual(4.5, self::contraste($couleurs[$texte], $couleurs[$fond]), $nom);
        }
    }

    #[TestDox('RG-309 — Barres vertes, rouges et du CW8 : 3 pour 1 avec la carte, la piste et la ligne survolée')]
    #[DataProvider('blocs')]
    public function testRG309Barres(string $debut): void
    {
        $couleurs = self::couleurs($debut);

        foreach (['positif', 'negatif', 'discret'] as $barre) {
            foreach (['surface', 'survol', 'bordure'] as $fond) {
                self::assertGreaterThanOrEqual(3.0, self::contraste($couleurs[$barre], $couleurs[$fond]), $barre.' sur '.$fond);
            }
        }
    }

    #[TestDox('RG-305 — Six couleurs de pastille distinctes, ni vertes, ni rouges, ni celles des pastilles de statut')]
    #[DataProvider('blocs')]
    public function testRG305SixCouleurs(string $debut): void
    {
        $couleurs = self::couleurs($debut);
        $pastilles = array_map(static fn (int $i): string => $couleurs['initiales-'.$i], range(1, 6));

        self::assertCount(6, array_unique($pastilles));
        foreach (['positif', 'negatif', 'danger', 'accent-doux', 'bordure'] as $interdite) {
            self::assertNotContains($couleurs[$interdite], $pastilles, $interdite);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function blocs(): iterable
    {
        foreach (self::BLOCS as $nom => $debut) {
            yield $nom => [$debut];
        }
    }

    /**
     * @return array<string, string> couleurs hexadécimales d'un bloc, par nom de variable
     */
    private static function couleurs(string $debut): array
    {
        $css = (string) file_get_contents(\dirname(__DIR__, 3).'/assets/styles/app.css');
        $depart = strpos($css, $debut);
        self::assertNotFalse($depart, $debut);
        $bloc = substr($css, $depart, (int) strpos($css, '}', $depart) - $depart);
        preg_match_all('/--([a-z0-9-]+):\s*(#[0-9a-f]{3}(?:[0-9a-f]{3})?)\s*;/i', $bloc, $trouvees);

        return array_combine($trouvees[1], $trouvees[2]);
    }

    private static function contraste(string $a, string $b): float
    {
        [$clair, $sombre] = [max(self::luminance($a), self::luminance($b)), min(self::luminance($a), self::luminance($b))];

        return ($clair + 0.05) / ($sombre + 0.05);
    }

    private static function luminance(string $couleur): float
    {
        $hexa = substr($couleur, 1);
        if (3 === \strlen($hexa)) {
            $hexa = $hexa[0].$hexa[0].$hexa[1].$hexa[1].$hexa[2].$hexa[2];
        }
        [$r, $v, $b] = array_map(static function (string $canal): float {
            $c = hexdec($canal) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split($hexa, 2));

        return 0.2126 * $r + 0.7152 * $v + 0.0722 * $b;
    }
}
