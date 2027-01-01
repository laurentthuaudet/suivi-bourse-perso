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
    #[TestDox('RG-68 — Mesure du contraste : un filtre simple change le résultat, qu\'il porte sur le texte seul ou sur le bloc (texte et fond)')]
    #[DataProvider('filtresQuiChangentLeResultat')]
    public function testRG68FiltreCompteDansLaMesure(string $filtre, bool $surLeBloc, string $fond, string $texte, bool $suffisant): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->poser($filtre, $surLeBloc, $fond, $texte);

        $insuffisants = $this->contrastesInsuffisants(['#mesure span']);

        if ($suffisant) {
            self::assertSame([], $insuffisants);
        } else {
            self::assertCount(1, $insuffisants);
            self::assertStringStartsWith('#mesure span : ', $insuffisants[0]);
        }
    }

    /**
     * Chaque cas annonce ce qu'il prouve : le résultat serait l'inverse sans le filtre (témoins « sans filtre »)
     * ou avec le filtre posé à l'autre endroit (texte seul / bloc).
     *
     * @return iterable<string, array{string, bool, string, string, bool}>
     */
    public static function filtresQuiChangentLeResultat(): iterable
    {
        // Filtre sur le texte seul : le fond (porté par le bloc) n'est pas filtré.
        yield 'sans filtre : noir sur blanc' => ['none', false, '#fff', '#000', true];
        yield 'témoin sans filtre : gris moyen sur blanc, insuffisant' => ['none', false, '#fff', '#808080', false];
        yield 'témoin sans filtre : rouge sur blanc, insuffisant' => ['none', false, '#fff', '#f00', false];
        yield 'inversion totale du texte : blanc sur blanc' => ['invert(1)', false, '#fff', '#000', false];
        yield 'inversion partielle à 100 %' => ['invert(100%)', false, '#fff', '#000', false];
        yield 'luminosité nulle sur le texte seul : texte noir sur fond blanc' => ['brightness(0)', false, '#fff', '#000', true];
        yield 'luminosité réduite : gris moyen assombri, suffisant' => ['brightness(0.5)', false, '#fff', '#808080', true];
        yield 'luminosité doublée : gris moyen éclairci jusqu\'au blanc' => ['brightness(2)', false, '#fff', '#808080', false];
        yield 'contraste nul : gris sur blanc' => ['contrast(0)', false, '#fff', '#000', false];
        yield 'opacité nulle : texte fondu dans le fond' => ['opacity(0)', false, '#fff', '#000', false];
        yield 'niveaux de gris : rouge devenu gris foncé, suffisant' => ['grayscale(1)', false, '#fff', '#f00', true];

        // Filtre sur le bloc : il s'applique aussi au fond.
        yield 'luminosité nulle sur le bloc : fond noir, texte noir' => ['brightness(0)', true, '#fff', '#000', false];
        yield 'luminosité réduite sur le bloc : fond et texte assombris' => ['brightness(0.5)', true, '#fff', '#808080', false];
        yield 'inversion du bloc : texte blanc sur fond noir' => ['invert(1)', true, '#fff', '#000', true];
        yield 'niveaux de gris du bloc : blanc sur rouge devenu gris foncé' => ['grayscale(1)', true, '#f00', '#fff', true];
        yield 'témoin sans filtre : blanc sur rouge, insuffisant' => ['none', true, '#f00', '#fff', false];
    }

    #[TestDox('RG-68 — Mesure du contraste : un filtre qu\'elle ne sait pas calculer fait échouer la mesure au lieu d\'être ignoré')]
    #[DataProvider('filtresNonGeres')]
    public function testRG68FiltreNonGereFaitEchouer(string $filtre): void
    {
        $this->navigateur->request('GET', '/imports');
        $this->poser($filtre);

        $this->expectException(WebDriverException::class);
        $this->expectExceptionMessageIsOrContains('Filtre CSS non géré');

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
     * Texte de la couleur donnée sur le fond donné (porté par le bloc), avec le filtre sur le texte seul ou sur le bloc entier.
     */
    private function poser(string $filtre, bool $surLeBloc = false, string $fond = '#fff', string $texte = '#000'): void
    {
        $this->script(\sprintf(<<<'JS'
            document.querySelector('#mesure')?.remove();
            const bloc = document.createElement('div');
            bloc.id = 'mesure';
            bloc.style.cssText = 'background: ' + %s + '; color: ' + %s;
            bloc.innerHTML = '<span>Texte mesuré</span>';
            (%s ? bloc : bloc.querySelector('span')).style.filter = %s;
            document.body.appendChild(bloc);
            JS, json_encode($fond, \JSON_THROW_ON_ERROR), json_encode($texte, \JSON_THROW_ON_ERROR), json_encode($surLeBloc, \JSON_THROW_ON_ERROR), json_encode($filtre, \JSON_THROW_ON_ERROR)));
    }
}
