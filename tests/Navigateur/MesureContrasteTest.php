<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use Facebook\WebDriver\Exception\WebDriverException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * La mesure de contraste des tests navigateur (NavigateurTestCase::contrastesInsuffisants) tient compte de la propriété CSS « filter »
 * (RG-68 : la mesure doit voir ce que l'utilisateur voit) et refuse un filtre qu'elle ne sait pas calculer.
 */
final class MesureContrasteTest extends NavigateurTestCase
{
    #[TestDox('RG-68 — Mesure du contraste : un filtre simple sur le texte change le résultat (texte noir sur fond blanc : conforme sans filtre, insuffisant avec « invert(1) »)')]
    #[DataProvider('filtresQuiChangentLeResultat')]
    public function testRG68FiltreCompteDansLaMesure(string $filtre, bool $suffisant): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->poser($filtre);

        $insuffisants = $this->contrastesInsuffisants(['#mesure span']);

        if ($suffisant) {
            self::assertSame([], $insuffisants);
        } else {
            self::assertCount(1, $insuffisants);
            self::assertStringStartsWith('#mesure span : ', $insuffisants[0]);
        }
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function filtresQuiChangentLeResultat(): iterable
    {
        yield 'sans filtre' => ['none', true];
        yield 'inversion totale : blanc sur blanc' => ['invert(1)', false];
        yield 'inversion partielle à 100 %' => ['invert(100%)', false];
        yield 'luminosité nulle : fond noir, texte noir' => ['brightness(0)', true];
        yield 'contraste nul : gris sur blanc' => ['contrast(0)', false];
        yield 'opacité nulle : texte fondu dans le fond' => ['opacity(0)', false];
        yield 'niveaux de gris' => ['grayscale(1)', true];
    }

    #[TestDox('RG-68 — Mesure du contraste : un filtre qu\'elle ne sait pas calculer fait échouer la mesure au lieu d\'être ignoré')]
    #[DataProvider('filtresNonGeres')]
    public function testRG68FiltreNonGereFaitEchouer(string $filtre): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->poser($filtre);

        $this->expectException(WebDriverException::class);
        $this->expectExceptionMessage('Filtre CSS non géré');

        $this->contrastesInsuffisants(['#mesure span']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function filtresNonGeres(): iterable
    {
        yield 'flou' => ['blur(2px)'];
        yield 'teinte' => ['hue-rotate(90deg)'];
        yield 'saturation' => ['saturate(2)'];
        yield 'sépia' => ['sepia(1)'];
        yield 'ombre portée' => ['drop-shadow(2px 2px 2px #000)'];
        yield 'un filtre géré suivi d\'un filtre non géré' => ['brightness(1) blur(1px)'];
    }

    /**
     * Texte noir sur fond blanc, avec le filtre donné sur le texte.
     */
    private function poser(string $filtre): void
    {
        $this->script(\sprintf(<<<'JS'
            document.querySelector('#mesure')?.remove();
            const bloc = document.createElement('div');
            bloc.id = 'mesure';
            bloc.style.cssText = 'background: #fff; color: #000';
            bloc.innerHTML = '<span>Texte mesuré</span>';
            bloc.querySelector('span').style.filter = %s;
            document.body.appendChild(bloc);
            JS, json_encode($filtre, \JSON_THROW_ON_ERROR)));
    }
}
