<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Form\PageExpiree;
use App\Objectif\EnregistrementObjectifs;
use App\Objectif\SaisieLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Page « Objectifs de cours » : lecture du tableau (RG-141 à RG-143, RG-148 à RG-152, RG-154) et enregistrement (RG-144 à RG-147).
 * La coche « N/A » dans le navigateur est prouvée dans tests/Navigateur/ObjectifsCoursTest.
 */
final class ObjectifsCoursTest extends TestObjectifs
{
    // RG-141 — Page et colonnes

    #[TestDox('RG-141 — Deux lignes détenues et une ligne soldée : deux lignes avec les neuf colonnes dans l\'ordre, Sanofi absente (CA : Deux lignes détenues et une ligne soldée)')]
    public function testRG141DeuxLignesDetenuesEtUneSoldee(): void
    {
        $this->detenue('LVMH', self::LVMH, '700', quantite: '2');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '180', 'USD', '10', coursEur: '162');
        $this->soldee('Sanofi', self::SANOFI);

        $page = $this->ouvrir();

        self::assertSame(['NVIDIA Corp.', 'LVMH'], self::instruments($page));
        self::assertSame(
            ['Instrument', 'Valeur actuelle', 'Cours', 'N/A', 'Objectif bas', 'Objectif central', 'Objectif haut', 'Écart à l\'objectif central', 'Fourchette'],
            $page->filter('#objectifs thead th')->each(static fn (Crawler $th): string => $th->text()),
        );
        self::assertCount(9, $page->filter('#objectifs tbody tr')->first()->filter('td'));
        self::assertStringNotContainsString('Sanofi', $page->filter('#page-objectifs')->text());
        self::assertSame('Objectifs de cours', $page->filter('title')->text());
        self::assertSame('Objectifs de cours', $page->filter('h1')->text());
        self::assertSame('no-cache', $page->filter('meta[name="turbo-cache-control"]')->attr('content'));
    }

    #[TestDox('RG-141 — Sous le nom : « ISIN · symbole », ou le code ISIN seul sans « · » pour une ligne sans symbole')]
    public function testRG141IsinEtSymbole(): void
    {
        $this->detenue('LVMH', self::LVMH, '700', symbole: 'MC:xpar');
        $this->detenue('Sans symbole', self::NVIDIA, '10', symbole: null);

        $page = $this->ouvrir();

        self::assertSame(self::LVMH.' · MC:xpar', $page->filter('tr[data-isin="'.self::LVMH.'"] .details')->text());
        self::assertSame(self::NVIDIA, $page->filter('tr[data-isin="'.self::NVIDIA.'"] .details')->text());
    }

    #[TestDox('RG-141 — Toutes les lignes détenues sont présentes, quelle que soit leur visibilité sur la page « Portefeuille actuel » (le masquage vit dans le navigateur, RG-123)')]
    public function testRG141LigneMasqueeSurLePortefeuilleActuel(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');
        $portefeuille = $this->client->request('GET', '/portefeuille');
        self::assertCount(2, $portefeuille->filter('#repartition li'));

        $page = $this->ouvrir();

        self::assertCount(2, $page->filter('#objectifs tbody tr'));
    }

    // RG-142 — Ordre

    #[TestDox('RG-142 — Valeur actuelle décroissante puis ligne sans valeur actuelle : LVMH, NVIDIA Corp., Air Liquide (CA : Ligne sans valeur actuelle)')]
    public function testRG142Ordre(): void
    {
        $this->detenue('Air Liquide', self::AIR_LIQUIDE);
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60', quantite: '10');
        $this->detenue('LVMH', self::LVMH, '700', quantite: '2');

        self::assertSame(['LVMH', 'NVIDIA Corp.', 'Air Liquide'], self::instruments($this->ouvrir()));
    }

    #[TestDox('RG-142 — À valeur égale par nom puis code ISIN ; division sans ratio parmi les lignes sans valeur actuelle, en fin de tableau')]
    public function testRG142EgaliteEtDivisionSansRatio(): void
    {
        $this->detenue('Beta', 'FR0000000003', '100');
        $this->detenue('Alpha', 'FR0000000002', '100');
        $this->detenue('Alpha', 'FR0000000001', '100');
        $this->divisionSansRatio('Zeta', 'FR0000000009', '10');
        $this->detenue('Air Liquide', self::AIR_LIQUIDE);

        $page = $this->ouvrir();

        self::assertSame(['Alpha', 'Alpha', 'Beta', 'Air Liquide', 'Zeta'], self::instruments($page));
        self::assertSame(
            ['FR0000000001', 'FR0000000002', 'FR0000000003', self::AIR_LIQUIDE, 'FR0000000009'],
            $page->filter('#objectifs tbody tr')->each(static fn (Crawler $tr): string => (string) $tr->attr('data-isin')),
        );
    }

    #[TestDox('RG-142 — L\'ordre ne change ni après un enregistrement, ni quand on coche « N/A » (il ne dépend pas des objectifs)')]
    public function testRG142OrdreStableApresEnregistrement(): void
    {
        $this->detenue('LVMH', self::LVMH, '700', quantite: '2');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60', quantite: '10');
        $this->detenue('Air Liquide', self::AIR_LIQUIDE);

        $page = $this->enregistrerLaSaisie([
            self::NVIDIA => ['central' => '1000'],
            self::AIR_LIQUIDE => ['central' => '5', 'na' => true],
            self::LVMH => ['na' => true],
        ]);

        self::assertSame(['LVMH', 'NVIDIA Corp.', 'Air Liquide'], self::instruments($page));
    }

    // RG-143 — Valeur actuelle et cours

    #[TestDox('RG-143 — Action cotée en dollars : « 1 620,00 € » en valeur actuelle et « 180,00 USD » en cours (CA : Action cotée en dollars) ; action cotée en euros : « 700,00 € »')]
    public function testRG143CoursEnDevise(): void
    {
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '180', 'USD', '10', coursEur: '162');
        $this->detenue('LVMH', self::LVMH, '700');

        $page = $this->ouvrir();

        self::assertSame('1 620,00 €', self::cellule($page, self::NVIDIA, 'valeur-actuelle'));
        self::assertSame('180,00 USD', self::cellule($page, self::NVIDIA, 'cours'));
        self::assertSame('700,00 €', self::cellule($page, self::LVMH, 'cours'));
    }

    #[TestDox('RG-143 — Aucun cours jamais récupéré : « — » en valeur actuelle et en cours, champs saisissables')]
    public function testRG143SansCours(): void
    {
        $this->detenue('Air Liquide', self::AIR_LIQUIDE);

        $page = $this->ouvrir();

        self::assertSame('—', self::cellule($page, self::AIR_LIQUIDE, 'valeur-actuelle'));
        self::assertSame('—', self::cellule($page, self::AIR_LIQUIDE, 'cours'));
        self::assertSame('—', self::cellule($page, self::AIR_LIQUIDE, 'ecart'));
        self::assertCount(3, $page->filter('tr[data-isin="'.self::AIR_LIQUIDE.'"] input[type="text"]:not([readonly])'));
    }

    #[TestDox('RG-143 — Cours récupéré avant la conservation de sa devise : cours « — » et écart « — » jusqu\'à la prochaine actualisation')]
    public function testRG143CoursSansDevise(): void
    {
        $ligne = $this->detenue('LVMH', self::LVMH, '700');
        $this->objectifs($ligne, null, '800', null);
        $this->entityManager()->getConnection()->executeStatement('UPDATE ligne SET cours_devise = NULL, cours_devise_valeur = NULL');

        $page = $this->ouvrir();

        self::assertSame('700,00 €', self::cellule($page, self::LVMH, 'valeur-actuelle'));
        self::assertSame('—', self::cellule($page, self::LVMH, 'cours'));
        self::assertSame('—', self::cellule($page, self::LVMH, 'ecart'));
    }

    #[TestDox('RG-143 / RG-148 — Division d\'actions sans ratio : valeur actuelle « — », cours affiché normalement, écart calculé')]
    public function testRG143DivisionSansRatio(): void
    {
        $ligne = $this->divisionSansRatio('Division', self::NVIDIA, '19.04');
        $this->objectifs($ligne, null, '28.3', null);

        $page = $this->ouvrir();

        self::assertSame('—', self::cellule($page, self::NVIDIA, 'valeur-actuelle'));
        self::assertSame('19,04 €', self::cellule($page, self::NVIDIA, 'cours'));
        self::assertSame('+48,63 %', self::cellule($page, self::NVIDIA, 'ecart'));
    }

    #[TestDox('RG-143 — Cours plus ancien que les derniers cours : « Cours du <date> » sous le cours, « Derniers cours : <date> » sous le titre')]
    public function testRG143CoursAncien(): void
    {
        $this->detenue('LVMH', self::LVMH, '700', date: '2026-12-01');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60', date: '2026-11-28');

        $page = $this->ouvrir();

        self::assertSame('Derniers cours : 01/12/2026', $page->filter('#derniers-cours')->text());
        self::assertCount(0, $page->filter('tr[data-isin="'.self::LVMH.'"] .cours-ancien'));
        self::assertSame('Cours du 28/11/2026', $page->filter('tr[data-isin="'.self::NVIDIA.'"] .cours-ancien')->text());
    }

    #[TestDox('RG-143 — Aucun cours connu : « Aucun cours connu. Actualisez les cours. » sous le titre')]
    public function testRG143AucunCoursConnu(): void
    {
        $this->detenue('LVMH', self::LVMH);

        self::assertSame('Aucun cours connu. Actualisez les cours.', $this->ouvrir()->filter('#derniers-cours')->text());
    }

    #[TestDox('RG-143 — Cours de 0,00 : « 0,00 € » ; Londres : « 12,34 GBP » sans conversion')]
    public function testRG143CoursNulEtLondres(): void
    {
        $this->detenue('Nul', self::LVMH, '0', coursEur: '0');
        $this->detenue('Londres', self::NVIDIA, '12.34', 'GBP', '1', coursEur: '14.5');

        $page = $this->ouvrir();

        self::assertSame('0,00 €', self::cellule($page, self::LVMH, 'cours'));
        self::assertSame('12,34 GBP', self::cellule($page, self::NVIDIA, 'cours'));
    }

    // RG-144 — Saisie

    #[TestDox('RG-144 — « 28.3 » saisi en objectif central : enregistré et affiché « 28,3 » (CA : Objectif décimal) ; « 28,3 » identique')]
    #[DataProvider('separateursDecimaux')]
    public function testRG144ObjectifDecimal(string $saisie): void
    {
        $this->detenue('LVMH', self::LVMH, '700');

        $page = $this->enregistrerLaSaisie([self::LVMH => ['central' => $saisie]]);

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame('28,3', self::champ($page, self::LVMH, 'central'));
        self::assertSame(['bas' => null, 'central' => '28.3000', 'haut' => null, 'na' => false], $this->enBase(self::LVMH));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function separateursDecimaux(): iterable
    {
        yield 'RG-144 — point' => ['28.3'];
        yield 'RG-144 — virgule' => ['28,3'];
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function objectifsAcceptes(): iterable
    {
        yield 'RG-144 — espaces dans la saisie' => ['1 234,5', '1234.5000', '1 234,5'];
        yield 'RG-144 — espace en début et en fin' => [' 12,5 ', '12.5000', '12,5'];
        yield 'RG-144 — 4 décimales' => ['10,1234', '10.1234', '10,1234'];
        yield 'RG-144 — zéros finaux non comptés' => ['10,12340', '10.1234', '10,1234'];
        yield 'RG-144 — encore plus de zéros finaux' => ['10,123400', '10.1234', '10,1234'];
        yield 'RG-144 — borne haute' => ['9999999,9999', '9999999.9999', '9 999 999,9999'];
        yield 'RG-144 — « 10,80 » s\'affiche « 10,8 »' => ['10,80', '10.8000', '10,8'];
        yield 'RG-144 — « 46 » s\'affiche « 46 »' => ['46', '46.0000', '46'];
    }

    #[TestDox('RG-144 — Saisies acceptées, enregistrées et affichées telles qu\'enregistrées, sans zéro inutile')]
    #[DataProvider('objectifsAcceptes')]
    public function testRG144Acceptes(string $saisie, string $enBase, string $affiche): void
    {
        $this->detenue('LVMH', self::LVMH, '700');

        $page = $this->enregistrerLaSaisie([self::LVMH => ['bas' => $saisie]]);

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame($enBase, $this->enBase(self::LVMH)['bas'] ?? null);
        self::assertSame($affiche, self::champ($page, self::LVMH, 'bas'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function objectifsRefuses(): iterable
    {
        yield 'RG-144 — zéro (CA : Objectif nul)' => ['0'];
        yield 'RG-144 — négatif' => ['-5'];
        yield 'RG-144 — texte' => ['abc'];
        yield 'RG-144 — deux virgules' => ['12,34,5'];
        yield 'RG-144 — notation scientifique' => ['1e3'];
        yield 'RG-144 — 5 décimales' => ['10,12345'];
        yield 'RG-144 — dix millions' => ['10000000'];
    }

    #[TestDox('RG-144 — Saisie refusée : message sous le champ, saisie conservée, aucun objectif enregistré (CA : Objectif nul)')]
    #[DataProvider('objectifsRefuses')]
    public function testRG144Refuses(string $saisie): void
    {
        $this->detenue('LVMH', self::LVMH, '700');

        $page = $this->enregistrerLaSaisie([self::LVMH => ['bas' => $saisie]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([self::AUCUN_ENREGISTRE], self::messages($page));
        self::assertSame([self::REFUS], self::erreurs($page, self::LVMH));
        self::assertSame($saisie, self::champ($page, self::LVMH, 'bas'));
        self::assertNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-144 — Un seul objectif saisi (central seul, bas seul, haut seul) : accepté')]
    public function testRG144UnSeulObjectif(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');
        $this->detenue('Air Liquide', self::AIR_LIQUIDE, '100');

        $page = $this->enregistrerLaSaisie([self::LVMH => ['central' => '800'], self::NVIDIA => ['bas' => '50'], self::AIR_LIQUIDE => ['haut' => '150']]);

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame(['bas' => null, 'central' => '800.0000', 'haut' => null, 'na' => false], $this->enBase(self::LVMH));
        self::assertSame(['bas' => '50.0000', 'central' => null, 'haut' => null, 'na' => false], $this->enBase(self::NVIDIA));
        self::assertSame(['bas' => null, 'central' => null, 'haut' => '150.0000', 'na' => false], $this->enBase(self::AIR_LIQUIDE));
    }

    #[TestDox('RG-144 — Champ vidé puis enregistrement : l\'objectif est effacé ; les trois champs vidés : plus aucun objectif, plus de rangée')]
    public function testRG144ChampVide(): void
    {
        $ligne = $this->detenue('LVMH', self::LVMH, '700');
        $this->objectifs($ligne, '10', '20', '30');

        $page = $this->enregistrerLaSaisie([self::LVMH => ['central' => '']]);

        self::assertSame(['bas' => '10.0000', 'central' => null, 'haut' => '30.0000', 'na' => false], $this->enBase(self::LVMH));
        self::assertSame('', self::champ($page, self::LVMH, 'central'));

        $this->enregistrerLaSaisie([self::LVMH => ['bas' => '', 'haut' => '  ']]);

        self::assertNull($this->enBase(self::LVMH));
        self::assertSame(0, $this->nombreDeRangees());
    }

    #[TestDox('RG-144 — Ligne sans cours : objectifs acceptés, comparés au cours dès qu\'il est connu')]
    public function testRG144LigneSansCours(): void
    {
        $this->detenue('Air Liquide', self::AIR_LIQUIDE);

        $page = $this->enregistrerLaSaisie([self::AIR_LIQUIDE => ['central' => '28,3']]);

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame('28,3', self::champ($page, self::AIR_LIQUIDE, 'central'));
        self::assertSame('—', self::cellule($page, self::AIR_LIQUIDE, 'ecart'));
    }

    #[TestDox('RG-144 / RG-148 — Action cotée à Londres : objectifs en livres, « 1234 » pour 12,34 £ vaut 1 234 £ (écart +9 900,00 %)')]
    public function testRG144Londres(): void
    {
        $this->detenue('Londres', self::NVIDIA, '12.34', 'GBP', '1', coursEur: '14.5');

        $page = $this->enregistrerLaSaisie([self::NVIDIA => ['central' => '1234']]);

        self::assertSame('1 234', self::champ($page, self::NVIDIA, 'central'));
        self::assertSame('+9 900,00 %', self::cellule($page, self::NVIDIA, 'ecart'));
    }

    // RG-145 — Ordre

    /**
     * @return iterable<string, array{string, string, string, bool}>
     */
    public static function ordres(): iterable
    {
        yield 'RG-145 — bas = central = haut accepté' => ['10', '10', '10', true];
        yield 'RG-145 — bas au-dessus du central (CA : Objectif bas au-dessus du central)' => ['30', '28,3', '', false];
        yield 'RG-145 — bas > haut, central vide' => ['30', '', '20', false];
        yield 'RG-145 — central > haut, bas vide' => ['', '30', '20', false];
    }

    #[TestDox('RG-145 — Ordre bas ≤ central ≤ haut : égalités acceptées, sinon message sur la ligne et rien d\'enregistré')]
    #[DataProvider('ordres')]
    public function testRG145Ordre(string $bas, string $central, string $haut, bool $accepte): void
    {
        $this->detenue('LVMH', self::LVMH, '700');

        $page = $this->enregistrerLaSaisie([self::LVMH => ['bas' => $bas, 'central' => $central, 'haut' => $haut]]);

        if ($accepte) {
            self::assertSame([self::ENREGISTRES], self::messages($page));
            self::assertNotNull($this->enBase(self::LVMH));

            return;
        }
        self::assertResponseStatusCodeSame(422);
        self::assertSame([self::AUCUN_ENREGISTRE], self::messages($page));
        self::assertSame([self::ORDRE], $page->filter('tr[data-isin="'.self::LVMH.'"] .erreur-ligne')->each(static fn (Crawler $c): string => $c->text()));
        self::assertNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-145 — Erreur de format et erreur d\'ordre sur la même ligne : seule l\'erreur de format est affichée')]
    public function testRG145FormatEtOrdre(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');

        $page = $this->enregistrerLaSaisie([self::LVMH => ['bas' => '30', 'central' => '28,3', 'haut' => 'abc']]);

        self::assertSame([self::REFUS], self::erreurs($page, self::LVMH));
        self::assertCount(0, $page->filter('.erreur-ligne'));
    }

    #[TestDox('RG-144 / RG-145 — C9 : chaque objectif en erreur est relié à son message et signalé ; l\'erreur d\'ordre relie les objectifs saisis')]
    public function testRG144ChampsReliesAuxErreurs(): void
    {
        $id = (int) $this->detenue('LVMH', self::LVMH, '700')->getId();
        $bas = '#objectifs_l'.$id.'_bas';
        $central = '#objectifs_l'.$id.'_central';
        $haut = '#objectifs_l'.$id.'_haut';
        $page = $this->ouvrir();
        foreach ([$bas, $central, $haut] as $champ) {
            self::assertSame([null, null], self::aria($page, $champ));
        }

        $page = $this->enregistrerLaSaisie([self::LVMH => ['bas' => 'abc', 'central' => '28,3']]);

        self::assertSame(['objectifs_l'.$id.'_bas_error1', 'true'], self::aria($page, $bas));
        self::assertSame([null, null], self::aria($page, $central));

        $page = $this->enregistrerLaSaisie([self::LVMH => ['bas' => '30', 'central' => '28,3']]);

        self::assertSame(['objectifs_l'.$id.'_error1', 'true'], self::aria($page, $bas));
        self::assertSame(['objectifs_l'.$id.'_error1', 'true'], self::aria($page, $central));
        self::assertSame([null, null], self::aria($page, $haut), 'Le champ vide n\'est pas comparé.');
    }

    #[TestDox('RG-145 — Ordre vérifié même sur une ligne cochée « N/A »')]
    public function testRG145LigneNonApplicable(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');

        $page = $this->enregistrerLaSaisie([self::LVMH => ['bas' => '30', 'central' => '28,3', 'na' => true]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([self::ORDRE], $page->filter('.erreur-ligne')->each(static fn (Crawler $c): string => $c->text()));
        self::assertNull($this->enBase(self::LVMH));
    }

    // RG-146 — Enregistrement

    #[TestDox('RG-146 — Deux lignes saisies : « Objectifs enregistrés. », objectifs, écart et fourchette affichés (CA : Deux lignes saisies)')]
    public function testRG146DeuxLignesSaisies(): void
    {
        $this->detenue('LVMH', self::LVMH, '19.04');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60', quantite: '10');

        $page = $this->enregistrerLaSaisie([
            self::LVMH => ['bas' => '10,8', 'central' => '28,3', 'haut' => '46,8'],
            self::NVIDIA => ['central' => '48'],
        ]);

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame(['10,8', '28,3', '46,8'], [self::champ($page, self::LVMH, 'bas'), self::champ($page, self::LVMH, 'central'), self::champ($page, self::LVMH, 'haut')]);
        self::assertSame('+48,63 %', self::cellule($page, self::LVMH, 'ecart'));
        self::assertSame('-20,00 %', self::cellule($page, self::NVIDIA, 'ecart'));
        self::assertCount(1, $page->filter('tr[data-isin="'.self::LVMH.'"] .fourchette'));
        self::assertCount(0, $page->filter('tr[data-isin="'.self::NVIDIA.'"] .fourchette'));
    }

    #[TestDox('RG-146 — Une valeur refusée : message en haut, erreur sous le champ de NVIDIA Corp., saisies de LVMH conservées, rien d\'enregistré (CA : Une valeur refusée)')]
    public function testRG146UneValeurRefusee(): void
    {
        $this->detenue('LVMH', self::LVMH, '700', quantite: '2');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60', quantite: '10');

        $page = $this->enregistrerLaSaisie([self::LVMH => ['bas' => '600', 'central' => '800', 'haut' => '900', 'na' => false], self::NVIDIA => ['haut' => 'abc']]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([self::AUCUN_ENREGISTRE], self::messages($page));
        self::assertSame([self::REFUS], self::erreurs($page, self::NVIDIA));
        self::assertSame([], self::erreurs($page, self::LVMH));
        self::assertSame('abc', self::champ($page, self::NVIDIA, 'haut'));
        self::assertSame(['600', '800', '900'], [self::champ($page, self::LVMH, 'bas'), self::champ($page, self::LVMH, 'central'), self::champ($page, self::LVMH, 'haut')]);
        self::assertSame(0, $this->nombreDeRangees());
    }

    #[TestDox('RG-146 — Plusieurs lignes en erreur : chaque erreur sous son champ ou sur sa ligne, un seul message en haut ; saisies et coches de toutes les lignes conservées')]
    public function testRG146PlusieursErreurs(): void
    {
        $this->detenue('LVMH', self::LVMH, '700', quantite: '2');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60', quantite: '10');
        $this->detenue('Air Liquide', self::AIR_LIQUIDE, '10');

        $page = $this->enregistrerLaSaisie([
            self::LVMH => ['bas' => '0'],
            self::NVIDIA => ['bas' => '30', 'central' => '20'],
            self::AIR_LIQUIDE => ['central' => '15', 'na' => true],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([self::AUCUN_ENREGISTRE], self::messages($page));
        self::assertSame([self::REFUS], self::erreurs($page, self::LVMH));
        self::assertSame([self::ORDRE], self::erreurs($page, self::NVIDIA));
        self::assertSame([], self::erreurs($page, self::AIR_LIQUIDE));
        self::assertSame('15', self::champ($page, self::AIR_LIQUIDE, 'central'));
        self::assertCount(1, $page->filter('tr[data-isin="'.self::AIR_LIQUIDE.'"] input[type="checkbox"][checked]'));
        self::assertCount(1, $page->filter('tr[data-isin="'.self::AIR_LIQUIDE.'"].non-applicable'));
        self::assertSame(0, $this->nombreDeRangees());
    }

    #[TestDox('RG-146 / RG-152 — Après un refus, écart, fourchette et chiffres clés restent ceux des objectifs enregistrés, pas de la saisie')]
    public function testRG152ChiffresInchangesApresUnRefus(): void
    {
        $ligne = $this->detenue('LVMH', self::LVMH, '19.04');
        $this->objectifs($ligne, '10.8', '28.3', '46.8');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');
        $avant = $this->ouvrir();

        $apres = $this->enregistrerLaSaisie([self::LVMH => ['central' => '40'], self::NVIDIA => ['haut' => 'abc']]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('40', self::champ($apres, self::LVMH, 'central'));
        self::assertSame('+48,63 %', self::cellule($apres, self::LVMH, 'ecart'));
        self::assertSame(self::chiffre($avant, 'chiffre-potentiel'), self::chiffre($apres, 'chiffre-potentiel'));
        self::assertSame('1 / 2', self::chiffre($apres, 'chiffre-lignes-avec-objectif'));
        self::assertSame($avant->filter('tr[data-isin="'.self::LVMH.'"] .fourchette')->html(), $apres->filter('tr[data-isin="'.self::LVMH.'"] .fourchette')->html());
    }

    #[TestDox('RG-146 — Enregistrement sans aucune modification : « Objectifs enregistrés. », rien ne change')]
    public function testRG146SansModification(): void
    {
        $ligne = $this->detenue('LVMH', self::LVMH, '700');
        $this->objectifs($ligne, '600', '800', '900', true);
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');

        $page = $this->enregistrerLaSaisie([]);

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame(['bas' => '600.0000', 'central' => '800.0000', 'haut' => '900.0000', 'na' => true], $this->enBase(self::LVMH));
        self::assertNull($this->enBase(self::NVIDIA));
        self::assertSame(1, $this->nombreDeRangees());
    }

    #[TestDox('RG-146 — Page expirée : « La page a expiré : rechargez-la puis recommencez. », rien n\'est enregistré')]
    public function testRG146PageExpiree(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $formulaire = $this->formulaire($this->ouvrir(), [self::LVMH => ['central' => '800']]);
        $this->expirerLaPage();

        $page = $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([PageExpiree::MESSAGE], self::messages($page));
        self::assertNull($this->enBase(self::LVMH));
    }

    #[TestDox('RG-146 — Envoi tronqué (champ témoin absent) : traité comme une page expirée, rien n\'est enregistré, y compris les champs reçus')]
    public function testRG146TemoinAbsent(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');
        $formulaire = $this->formulaire($this->ouvrir(), [self::LVMH => ['central' => '800'], self::NVIDIA => ['haut' => 'abc']]);
        $valeurs = $formulaire->getPhpValues();
        $objectifs = $valeurs['objectifs'] ?? null;
        self::assertIsArray($objectifs);
        self::assertSame('1', $objectifs['temoin'] ?? null);
        unset($objectifs['temoin']);
        $valeurs['objectifs'] = $objectifs;

        $page = $this->client->request('POST', '/objectifs', $valeurs);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([PageExpiree::MESSAGE], self::messages($page));
        self::assertSame(0, $this->nombreDeRangees());
    }

    #[TestDox('RG-146 — Le champ témoin est le dernier champ de ligne envoyé du formulaire')]
    public function testRG146TemoinEnDernier(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');

        $page = $this->ouvrir();

        $noms = $page->filter('#formulaire-objectifs input')->each(static fn (Crawler $c): string => (string) $c->attr('name'));
        $champs = array_values(array_filter($noms, static fn (string $nom): bool => str_starts_with($nom, 'objectifs[l') || 'objectifs[temoin]' === $nom));
        self::assertSame('objectifs[temoin]', end($champs));
    }

    #[TestDox('RG-146 — Ligne soldée entre l\'ouverture et l\'enregistrement : ses saisies sont ignorées même refusables, les autres lignes enregistrées, elle disparaît de la page')]
    public function testRG146LigneSoldeeEntreTemps(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');
        $formulaire = $this->formulaire($this->ouvrir(), [self::LVMH => ['central' => 'abc'], self::NVIDIA => ['central' => '48']]);
        $this->vendre(self::LVMH);

        $page = $this->client->submit($formulaire);
        $page = $this->client->getResponse()->isRedirect() ? $this->client->followRedirect() : $page;

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame(['NVIDIA Corp.'], self::instruments($page));
        self::assertNull($this->enBase(self::LVMH));
        self::assertSame('48.0000', $this->enBase(self::NVIDIA)['central'] ?? null);
    }

    #[TestDox('RG-146 — Ligne supprimée entre l\'ouverture et l\'enregistrement (suppression d\'import) : sa saisie est ignorée, les autres lignes sont enregistrées, sans erreur')]
    public function testRG146LigneSupprimeeEntreTemps(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $disparue = $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');
        $idLvmh = $this->ligne(self::LVMH)->getId();
        $idDisparue = $disparue->getId();
        self::assertNotNull($idLvmh);
        self::assertNotNull($idDisparue);
        // La ligne est connue de l'entity manager (chargée en début de requête) puis supprimée par une autre requête.
        $this->entityManager()->getConnection()->executeStatement('DELETE FROM operation WHERE ligne_id = :id', ['id' => $idDisparue]);
        $this->entityManager()->getConnection()->executeStatement('DELETE FROM ligne WHERE id = :id', ['id' => $idDisparue]);

        static::getContainer()->get(EnregistrementObjectifs::class)->enregistrer([
            $idDisparue => new SaisieLigne(null, F::nombre('48'), null, false),
            $idLvmh => new SaisieLigne(null, F::nombre('800'), null, false),
        ]);

        $this->entityManager()->clear();
        self::assertSame('800.0000', $this->enBase(self::LVMH)['central'] ?? null);
        self::assertSame(1, $this->nombreDeRangees());
    }

    #[TestDox('RG-146 — Ligne soldée puis de nouveau détenue entre l\'ouverture et l\'enregistrement : ses saisies affichées sont enregistrées')]
    public function testRG146LigneSoldeePuisDeNouveauDetenue(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $formulaire = $this->formulaire($this->ouvrir(), [self::LVMH => ['central' => '800']]);
        $this->vendre(self::LVMH);
        $this->racheter(self::LVMH);

        $this->client->submit($formulaire);
        $page = $this->client->followRedirect();

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame('800.0000', $this->enBase(self::LVMH)['central'] ?? null);
    }

    #[TestDox('RG-146 — Ligne devenue détenue entre l\'ouverture et l\'enregistrement : absente du formulaire envoyé, elle apparaît dans la page à jour sans objectif')]
    public function testRG146LigneDevenueDetenue(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $formulaire = $this->formulaire($this->ouvrir(), [self::LVMH => ['central' => '800']]);
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');

        $this->client->submit($formulaire);
        $page = $this->client->followRedirect();

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame(['LVMH', 'NVIDIA Corp.'], self::instruments($page));
        self::assertSame('', self::champ($page, self::NVIDIA, 'central'));
        self::assertNull($this->enBase(self::NVIDIA));
        self::assertSame('800.0000', $this->enBase(self::LVMH)['central'] ?? null);
    }

    #[TestDox('RG-146 — Ligne devenue détenue entre l\'ouverture et un envoi refusé : elle reste affichée, éditable, avec ses objectifs enregistrés')]
    public function testRG146LigneDevenueDetenueEtRefus(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $formulaire = $this->formulaire($this->ouvrir(), [self::LVMH => ['central' => 'abc']]);
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');

        $page = $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['LVMH', 'NVIDIA Corp.'], self::instruments($page));
        self::assertCount(3, $page->filter('tr[data-isin="'.self::NVIDIA.'"] input[type="text"]'));
    }

    #[TestDox('RG-146 — Deux onglets : le dernier enregistrement l\'emporte pour toutes les lignes qu\'il contient')]
    public function testRG146DeuxOnglets(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');
        $premier = $this->formulaire($this->ouvrir(), [self::LVMH => ['central' => '800'], self::NVIDIA => ['central' => '70']]);
        $second = $this->formulaire($this->ouvrir(), [self::LVMH => ['central' => '900']]);

        $this->client->submit($premier);
        $this->client->submit($second);

        self::assertSame('900.0000', $this->enBase(self::LVMH)['central'] ?? null);
        self::assertNull($this->enBase(self::NVIDIA));
        self::assertSame(1, $this->nombreDeRangees());
    }

    #[TestDox('RG-146 — Double envoi rapide : un seul enregistrement effectif, sans erreur')]
    public function testRG146DoubleEnvoi(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $formulaire = $this->formulaire($this->ouvrir(), [self::LVMH => ['central' => '800']]);

        $this->client->submit($formulaire);
        self::assertResponseRedirects('/objectifs');
        self::assertSame([self::ENREGISTRES], self::messages($this->client->followRedirect()));
        $this->client->submit($formulaire);
        self::assertResponseRedirects('/objectifs');
        $page = $this->client->followRedirect();

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame(1, $this->nombreDeRangees());
        self::assertSame('800.0000', $this->enBase(self::LVMH)['central'] ?? null);
    }

    #[TestDox('RG-146 — Sans JavaScript : saisie et enregistrement fonctionnent ; la coche « N/A » ne rend les champs inactifs qu\'après l\'enregistrement')]
    public function testRG146SansJavaScript(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $avant = $this->ouvrir();
        self::assertCount(3, $avant->filter('tr[data-isin="'.self::LVMH.'"] input[type="text"]:not([readonly])'));

        $page = $this->enregistrerLaSaisie([self::LVMH => ['central' => '800', 'na' => true]]);

        self::assertCount(3, $page->filter('tr[data-isin="'.self::LVMH.'"] input[type="text"][readonly]'));
        self::assertCount(0, $page->filter('input[disabled]'));
    }

    #[TestDox('RG-146 — Écart, fourchette et chiffres clés ne sont calculés qu\'à l\'enregistrement ; une page rouverte sans enregistrer montre l\'état enregistré')]
    public function testRG146RecalculSeulementALEnregistrement(): void
    {
        $ligne = $this->detenue('LVMH', self::LVMH, '19.04');
        $this->objectifs($ligne, null, '28.3', null);
        $formulaire = $this->formulaire($this->ouvrir(), [self::LVMH => ['central' => '40']]);

        self::assertSame('+48,63 %', self::cellule($this->client->request('GET', '/objectifs'), self::LVMH, 'ecart'));
        $this->client->submit($formulaire);
        $page = $this->client->followRedirect();

        self::assertSame('+110,08 %', self::cellule($page, self::LVMH, 'ecart'));
    }

    // RG-147 — Ligne non applicable

    #[TestDox('RG-147 — Coche « N/A » sur une ligne sans objectif : acceptée')]
    public function testRG147CocheSansObjectif(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');

        $page = $this->enregistrerLaSaisie([self::LVMH => ['na' => true]]);

        self::assertSame([self::ENREGISTRES], self::messages($page));
        self::assertSame(['bas' => null, 'central' => null, 'haut' => null, 'na' => true], $this->enBase(self::LVMH));
    }

    #[TestDox('RG-147 — Ligne « N/A » : champs en lecture seule (jamais désactivés), objectifs conservés et estompés, écart et fourchette vides')]
    public function testRG147LigneNonApplicable(): void
    {
        $ligne = $this->detenue('LVMH', self::LVMH, '19.04');
        $this->objectifs($ligne, '10.8', '28.3', '46.8', true);

        $page = $this->ouvrir();

        $ligneHtml = $page->filter('tr[data-isin="'.self::LVMH.'"]');
        self::assertCount(1, $page->filter('tr[data-isin="'.self::LVMH.'"].non-applicable'));
        self::assertCount(3, $ligneHtml->filter('input[type="text"][readonly]'));
        self::assertCount(0, $ligneHtml->filter('input[disabled]'));
        self::assertCount(1, $ligneHtml->filter('input[type="checkbox"][checked]'));
        self::assertSame(['10,8', '28,3', '46,8'], [self::champ($page, self::LVMH, 'bas'), self::champ($page, self::LVMH, 'central'), self::champ($page, self::LVMH, 'haut')]);
        self::assertSame('', self::cellule($page, self::LVMH, 'ecart'));
        self::assertCount(0, $ligneHtml->filter('.fourchette'));
    }

    #[TestDox('RG-147 — Enregistrer sans toucher une ligne « N/A » conserve ses objectifs (ses champs sont envoyés, non vidés)')]
    public function testRG147ObjectifsConservesALEnregistrement(): void
    {
        $ligne = $this->detenue('LVMH', self::LVMH, '19.04');
        $this->objectifs($ligne, '10.8', '28.3', '46.8', true);
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');

        $this->enregistrerLaSaisie([self::NVIDIA => ['central' => '70']]);

        self::assertSame(['bas' => '10.8000', 'central' => '28.3000', 'haut' => '46.8000', 'na' => true], $this->enBase(self::LVMH));
    }

    #[TestDox('RG-147 — Ligne cochée « N/A » puis décochée : objectif central de 200 retrouvé, ligne de nouveau dans les chiffres clés (CA : Ligne cochée puis décochée)')]
    public function testRG147CocheDecoche(): void
    {
        $ligne = $this->detenue('NVIDIA Corp.', self::NVIDIA, '100');
        $this->objectifs($ligne, null, '200', null);

        $cochee = $this->enregistrerLaSaisie([self::NVIDIA => ['na' => true]]);
        self::assertSame('0 / 0', self::chiffre($cochee, 'chiffre-lignes-avec-objectif'));
        self::assertSame('—', self::chiffre($cochee, 'chiffre-potentiel'));
        self::assertSame('200', self::champ($cochee, self::NVIDIA, 'central'));

        $decochee = $this->enregistrerLaSaisie([self::NVIDIA => ['na' => false]]);

        self::assertSame('200', self::champ($decochee, self::NVIDIA, 'central'));
        self::assertSame('1 / 1', self::chiffre($decochee, 'chiffre-lignes-avec-objectif'));
        self::assertSame('+100,00 %', self::chiffre($decochee, 'chiffre-potentiel'));
        self::assertCount(3, $decochee->filter('tr[data-isin="'.self::NVIDIA.'"] input[type="text"]:not([readonly])'));
    }

    #[TestDox('RG-147 — Coche non enregistrée (page quittée) : sans effet')]
    public function testRG147CocheNonEnregistree(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $this->formulaire($this->ouvrir(), [self::LVMH => ['na' => true]]);

        $page = $this->ouvrir();

        self::assertCount(0, $page->filter('tr.non-applicable'));
        self::assertNull($this->enBase(self::LVMH));
    }

    // RG-148 — Écart

    #[TestDox('RG-148 — Cours 19,04 et central 28,3 : « +48,63 % » en vert ; cours 50 : « -43,40 % » en rouge ; cours égal : « 0,00 % » sans couleur')]
    public function testRG148EcartAffiche(): void
    {
        $this->objectifs($this->detenue('LVMH', self::LVMH, '19.04', quantite: '3'), null, '28.3', null);
        $this->objectifs($this->detenue('NVIDIA Corp.', self::NVIDIA, '50', quantite: '2'), null, '28.3', null);
        $this->objectifs($this->detenue('Air Liquide', self::AIR_LIQUIDE, '28.3'), null, '28.3', null);

        $page = $this->ouvrir();

        self::assertSame('+48,63 %', self::cellule($page, self::LVMH, 'ecart'));
        self::assertSame('positif', $page->filter('tr[data-isin="'.self::LVMH.'"] td.ecart span')->attr('class'));
        self::assertSame('-43,40 %', self::cellule($page, self::NVIDIA, 'ecart'));
        self::assertSame('negatif', $page->filter('tr[data-isin="'.self::NVIDIA.'"] td.ecart span')->attr('class'));
        self::assertSame('0,00 %', self::cellule($page, self::AIR_LIQUIDE, 'ecart'));
        self::assertSame('', $page->filter('tr[data-isin="'.self::AIR_LIQUIDE.'"] td.ecart span')->attr('class'));
    }

    #[TestDox('RG-148 — Sans objectif central, sans cours ou cours nul : « — », sans couleur')]
    public function testRG148NonCalculable(): void
    {
        $this->detenue('Sans central', self::LVMH, '10');
        $this->objectifs($this->detenue('Sans cours', self::NVIDIA), null, '20', null);
        $this->objectifs($this->detenue('Cours nul', self::AIR_LIQUIDE, '0', coursEur: '0'), null, '20', null);

        $page = $this->ouvrir();

        foreach ([self::LVMH, self::NVIDIA, self::AIR_LIQUIDE] as $isin) {
            self::assertSame('—', self::cellule($page, $isin, 'ecart'), $isin);
            self::assertSame('', $page->filter('tr[data-isin="'.$isin.'"] td.ecart span')->attr('class'), $isin);
        }
    }

    #[TestDox('RG-144 / RG-147 — Lecteur d\'écran : champs « Objectif bas : <instrument> », « Objectif central : … », « Objectif haut : … », coche « Non applicable : <instrument> », en-tête « N/A »')]
    public function testRG144RG147NomsAccessibles(): void
    {
        $this->objectifs($this->detenue('LVMH', self::LVMH, '19.04'), '10.8', '28.3', '46.8');

        $page = $this->ouvrir();
        $ligne = $page->filter('tr[data-isin="'.self::LVMH.'"]');

        foreach (['bas', 'central', 'haut'] as $champ) {
            self::assertSame(\sprintf('Objectif %s : LVMH', $champ), $ligne->filter('td.objectif-'.$champ.' input')->attr('aria-label'), $champ);
        }
        self::assertSame('Non applicable : LVMH', $ligne->filter('td.na input')->attr('aria-label'));
        self::assertSame('N/A', $page->filter('#objectifs th.na')->text());
    }

    // RG-149 — Fourchette

    #[TestDox('RG-149 — Fourchette de la maquette : barre, trois repères, central vers 49 % et point plein du cours vers 23 %, sans trait (CA : Fourchette de la maquette)')]
    public function testRG149Maquette(): void
    {
        $this->objectifs($this->detenue('LVMH', self::LVMH, '19.04'), '10.8', '28.3', '46.8');

        $fourchette = $this->ouvrir()->filter('tr[data-isin="'.self::LVMH.'"] .fourchette');

        self::assertSame('--debut: 0%; --fin: 100%', $fourchette->filter('.fourchette-piste')->attr('style'));
        self::assertSame('--position: 0%', $fourchette->filter('.fourchette-bas')->attr('style'));
        self::assertSame('--position: 48.6%', $fourchette->filter('.fourchette-central')->attr('style'));
        self::assertSame('--position: 100%', $fourchette->filter('.fourchette-haut')->attr('style'));
        self::assertSame('--position: 22.9%', $fourchette->filter('.fourchette-cours')->attr('style'));
        self::assertCount(0, $fourchette->filter('.fourchette-trait'));
        self::assertSame('fourchette-cours', $fourchette->filter('.fourchette-cours')->attr('class'), 'Point d\'une seule couleur, sans variante selon la position.');
        self::assertSame('img', $fourchette->attr('role'));
        self::assertSame('Cours 19,04 € : objectif bas 10,8, central 28,3, haut 46,8.', $fourchette->attr('aria-label'));
    }

    #[TestDox('RG-149 — Cours de 1 000 et plus : nombres du texte équivalent écrits comme à l\'écran, avec séparateur de milliers')]
    public function testRG149TexteEquivalentMilliers(): void
    {
        $this->objectifs($this->detenue('LVMH', self::LVMH, '1234.567'), '1000', '1500', '2000');

        $fourchette = $this->ouvrir()->filter('tr[data-isin="'.self::LVMH.'"] .fourchette');

        self::assertSame('Cours 1 234,57 € : objectif bas 1 000, central 1 500, haut 2 000.', $fourchette->attr('aria-label'));
    }

    #[TestDox('RG-149 — Bas et haut sans central : point sans repère central ; sans cours : repères sans point ; bas ou haut absent, bas = haut, ligne « N/A » : case vide')]
    public function testRG149ElementsPresents(): void
    {
        $this->objectifs($this->detenue('Sans central', self::LVMH, '15'), '10', null, '20');
        $this->objectifs($this->detenue('Sans cours', self::NVIDIA), '10', '15', '20');
        $this->objectifs($this->detenue('Sans haut', self::AIR_LIQUIDE, '15'), '10', '15', null);
        $this->objectifs($this->detenue('Bas égal haut', 'FR0000000001', '15'), '10', '10', '10');
        $this->objectifs($this->detenue('Cochée', 'FR0000000002', '15'), '10', '15', '20', true);

        $page = $this->ouvrir();

        $sansCentral = $page->filter('tr[data-isin="'.self::LVMH.'"] .fourchette');
        self::assertCount(0, $sansCentral->filter('.fourchette-central'));
        self::assertCount(1, $sansCentral->filter('.fourchette-bas'));
        self::assertCount(1, $sansCentral->filter('.fourchette-haut'));
        self::assertCount(1, $sansCentral->filter('.fourchette-cours'));
        $sansCours = $page->filter('tr[data-isin="'.self::NVIDIA.'"] .fourchette');
        self::assertCount(1, $sansCours->filter('.fourchette-central'));
        self::assertCount(0, $sansCours->filter('.fourchette-cours'));
        self::assertCount(0, $sansCours->filter('.fourchette-trait'));
        self::assertSame('Objectif bas 10, central 15, haut 20.', $sansCours->attr('aria-label'));
        foreach ([self::AIR_LIQUIDE, 'FR0000000001', 'FR0000000002'] as $isin) {
            self::assertCount(0, $page->filter('tr[data-isin="'.$isin.'"] .fourchette'), $isin);
        }
    }

    // RG-155 — Cours hors de la fourchette

    /**
     * @return iterable<string, array{string, string, string, string, string, string}>
     */
    public static function coursHorsFourchette(): iterable
    {
        yield 'RG-155 — cours 5,00 € : point au bord gauche, relié à la barre (CA : Cours sous l\'objectif bas)' => ['5', '--debut: 13.9%; --fin: 100%', '--position: 0%', '--de: 0%; --a: 13.9%', '--position: 55.7%', 'Cours 5,00 €, sous l\'objectif bas : objectif bas 10,8, central 28,3, haut 46,8.'];
        yield 'RG-155 — cours 50,00 € : point au bord droit, relié à la barre (CA : Cours au-dessus de l\'objectif haut)' => ['50', '--debut: 0%; --fin: 91.8%', '--position: 100%', '--de: 91.8%; --a: 100%', '--position: 44.6%', 'Cours 50,00 €, au-dessus de l\'objectif haut : objectif bas 10,8, central 28,3, haut 46,8.'];
        yield 'RG-155 — cours 200,00 € : barre sur la moitié gauche, point au bord droit (CA : Cours très au-dessus de l\'objectif haut)' => ['200', '--debut: 0%; --fin: 50%', '--position: 100%', '--de: 50%; --a: 100%', '--position: 24.3%', 'Cours 200,00 €, au-dessus de l\'objectif haut : objectif bas 10,8, central 28,3, haut 46,8.'];
    }

    #[TestDox('RG-155 — Cours hors de la fourchette : barre raccourcie, point plein hors de la barre, trait fin, texte équivalent')]
    #[DataProvider('coursHorsFourchette')]
    public function testRG155HorsFourchette(string $cours, string $piste, string $point, string $trait, string $central, string $libelle): void
    {
        $this->objectifs($this->detenue('LVMH', self::LVMH, $cours), '10.8', '28.3', '46.8');

        $fourchette = $this->ouvrir()->filter('tr[data-isin="'.self::LVMH.'"] .fourchette');

        self::assertSame($piste, $fourchette->filter('.fourchette-piste')->attr('style'));
        self::assertSame($point, $fourchette->filter('.fourchette-cours')->attr('style'));
        self::assertSame($trait, $fourchette->filter('.fourchette-trait')->attr('style'));
        self::assertSame($central, $fourchette->filter('.fourchette-central')->attr('style'));
        self::assertSame('fourchette-cours', $fourchette->filter('.fourchette-cours')->attr('class'), 'Point d\'une seule couleur, ni vert ni rouge.');
        self::assertSame($libelle, $fourchette->attr('aria-label'));
    }

    #[TestDox('RG-155 — Cours égal à l\'objectif bas ou haut : dans la fourchette, pas de trait, texte équivalent sans « sous » ni « au-dessus » ; cours hors fourchette sans central : point et trait, repères bas et haut seulement')]
    public function testRG155EgalitesEtSansCentral(): void
    {
        $this->objectifs($this->detenue('Égal au bas', self::LVMH, '10.8'), '10.8', '28.3', '46.8');
        $this->objectifs($this->detenue('Égal au haut', self::NVIDIA, '46.8'), '10.8', '28.3', '46.8');
        $this->objectifs($this->detenue('Hors, sans central', self::AIR_LIQUIDE, '5'), '10', null, '20');

        $page = $this->ouvrir();

        foreach ([self::LVMH, self::NVIDIA] as $isin) {
            $fourchette = $page->filter('tr[data-isin="'.$isin.'"] .fourchette');
            self::assertCount(0, $fourchette->filter('.fourchette-trait'), $isin);
            self::assertStringNotContainsString('sous', (string) $fourchette->attr('aria-label'));
            self::assertStringNotContainsString('au-dessus', (string) $fourchette->attr('aria-label'));
        }
        $horsSansCentral = $page->filter('tr[data-isin="'.self::AIR_LIQUIDE.'"] .fourchette');
        self::assertCount(1, $horsSansCentral->filter('.fourchette-trait'));
        self::assertCount(1, $horsSansCentral->filter('.fourchette-cours'));
        self::assertCount(0, $horsSansCentral->filter('.fourchette-central'));
        self::assertSame('Cours 5,00 €, sous l\'objectif bas : objectif bas 10, haut 20.', $horsSansCentral->attr('aria-label'));
    }

    // RG-150 à RG-152 — Chiffres clés

    #[TestDox('RG-150 / RG-152 — LVMH (+10,00 %) et NVIDIA Corp. (-20,00 %) : « +1,00 % » ; les deux chiffres clés au-dessus du tableau, « Potentiel moyen pondéré » en premier (CA : Deux lignes retenues, Ouverture de la page)')]
    public function testRG150RG152ChiffresCles(): void
    {
        $this->objectifs($this->detenue('LVMH', self::LVMH, '700', quantite: '2'), null, '770', null);
        $this->objectifs($this->detenue('NVIDIA Corp.', self::NVIDIA, '60', quantite: '10'), null, '48', null);

        $page = $this->ouvrir();

        self::assertSame(
            ['Potentiel moyen pondéré', 'Lignes avec un objectif central'],
            $page->filter('#chiffres-cles dt')->each(static fn (Crawler $dt): string => $dt->text()),
        );
        self::assertSame('+1,00 %', self::chiffre($page, 'chiffre-potentiel'));
        self::assertSame('positif', $page->filter('#chiffre-potentiel dd')->attr('class'));
        self::assertSame('2 / 2', self::chiffre($page, 'chiffre-lignes-avec-objectif'));
        $html = $page->filter('#page-objectifs')->html();
        self::assertLessThan((int) strpos($html, 'id="objectifs"'), (int) strpos($html, 'id="chiffres-cles"'));
    }

    #[TestDox('RG-150 / RG-148 / RG-62 — Potentiel moyen pondéré négatif : « -20,00 % » avec la classe « negatif » (rouge), comme l\'écart de la ligne (C4)')]
    public function testRG150PotentielNegatifEnRouge(): void
    {
        $this->objectifs($this->detenue('NVIDIA Corp.', self::NVIDIA, '60', quantite: '10'), null, '48', null);

        $page = $this->ouvrir();

        self::assertSame('-20,00 %', self::chiffre($page, 'chiffre-potentiel'));
        self::assertSame('negatif', $page->filter('#chiffre-potentiel dd')->attr('class'));
        self::assertSame('negatif', $page->filter('tr[data-isin="'.self::NVIDIA.'"] td.ecart span')->attr('class'));
    }

    #[TestDox('RG-151 — Trois lignes dont une « N/A » : « 1 / 2 » (CA : Une ligne non applicable)')]
    public function testRG151UneLigneNonApplicable(): void
    {
        $this->objectifs($this->detenue('LVMH', self::LVMH, '700'), null, '770', null);
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');
        $this->objectifs($this->detenue('Air Liquide', self::AIR_LIQUIDE, '100'), null, '120', null, true);

        self::assertSame('1 / 2', self::chiffre($this->ouvrir(), 'chiffre-lignes-avec-objectif'));
    }

    #[TestDox('RG-156 / RG-157 — LVMH 1 400,00 € avec central, NVIDIA Corp. 600,00 € sans, Air Liquide 5 000,00 € « N/A » : « 1 / 2 » et dessous « 70,00 % de la valeur concernée · 1 ligne non applicable » (CA : Une ligne sans objectif central et une ligne non applicable)')]
    public function testRG156RG157Exemple(): void
    {
        $this->objectifs($this->detenue('LVMH', self::LVMH, '700', quantite: '2'), null, '770', null);
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60', quantite: '10');
        $this->objectifs($this->detenue('Air Liquide', self::AIR_LIQUIDE, '100', quantite: '50'), null, '120', null, true);

        $page = $this->ouvrir();

        self::assertSame('1 / 2', self::chiffre($page, 'chiffre-lignes-avec-objectif'));
        self::assertSame('70,00 % de la valeur concernée · 1 ligne non applicable', self::sousLigne($page));
    }

    #[TestDox('RG-156 / RG-157 — Quinze lignes dont deux « N/A », douze des treize autres avec un objectif central (88,94 % de la valeur) : « 12 / 13 » et « 88,94 % de la valeur concernée · 2 lignes non applicables » (CA : Chiffre clé de la maquette)')]
    public function testRG157ChiffreCleDeLaMaquette(): void
    {
        for ($i = 1; $i <= 15; ++$i) {
            $isin = 'FR'.str_pad((string) $i, 10, '0', \STR_PAD_LEFT);
            // Valeurs actuelles : onze lignes à 700 €, une à 1 194 € (central : 8 894 €), une à 1 106 € sans central, deux « N/A » à 500 €.
            $cours = match (true) {
                $i <= 11 => '700',
                12 === $i => '1194',
                13 === $i => '1106',
                default => '500',
            };
            $ligne = $this->detenue('Ligne '.$i, $isin, $cours, symbole: null);
            if ($i <= 12) {
                $this->objectifs($ligne, null, '2000', null);
            } elseif ($i >= 14) {
                $this->objectifs($ligne, null, '2000', null, true);
            }
        }

        $page = $this->ouvrir();

        self::assertSame('12 / 13', self::chiffre($page, 'chiffre-lignes-avec-objectif'));
        self::assertSame('88,94 % de la valeur concernée · 2 lignes non applicables', self::sousLigne($page));
    }

    #[TestDox('RG-157 — Aucune ligne cochée : part seule, sans « · » ; deux lignes cochées : pluriel ; toutes cochées : « 0 / 0 » et « 2 lignes non applicables » seul')]
    public function testRG157MentionsSelonLesLignesCochees(): void
    {
        $this->objectifs($this->detenue('LVMH', self::LVMH, '100'), null, '110', null);
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '100');

        self::assertSame('50,00 % de la valeur concernée', self::sousLigne($this->ouvrir()));

        $this->enregistrerLaSaisie([self::NVIDIA => ['na' => true]]);
        self::assertSame('100,00 % de la valeur concernée · 1 ligne non applicable', self::sousLigne($this->ouvrir()));

        $this->enregistrerLaSaisie([self::LVMH => ['na' => true]]);
        $toutes = $this->ouvrir();
        self::assertSame('0 / 0', self::chiffre($toutes, 'chiffre-lignes-avec-objectif'));
        self::assertSame('2 lignes non applicables', self::sousLigne($toutes));
    }

    #[TestDox('RG-156 / RG-157 — Ni part de la valeur concernée (aucune valeur actuelle) ni ligne cochée : pas de seconde ligne')]
    public function testRG156RG157SansSecondeLigne(): void
    {
        $this->detenue('LVMH', self::LVMH);

        $page = $this->ouvrir();

        self::assertSame('0 / 1', self::chiffre($page, 'chiffre-lignes-avec-objectif'));
        self::assertCount(0, $page->filter('#chiffre-lignes-avec-objectif dd.sous-ligne'));
    }

    #[TestDox('RG-152 / RG-157 — Après un refus, part de la valeur concernée et lignes non applicables restent ceux des coches enregistrées, pas de la saisie (CA : Ligne cochée « N/A » mais non enregistrée)')]
    public function testRG152RG157ChiffresInchangesApresUnRefus(): void
    {
        $this->objectifs($this->detenue('LVMH', self::LVMH, '100'), null, '110', null);
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '100');
        $avant = self::sousLigne($this->ouvrir());

        $apres = $this->enregistrerLaSaisie([self::NVIDIA => ['na' => true, 'haut' => 'abc']]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('50,00 % de la valeur concernée', $avant);
        self::assertSame($avant, self::sousLigne($apres));
        self::assertSame('1 / 2', self::chiffre($apres, 'chiffre-lignes-avec-objectif'));
    }

    #[TestDox('RG-150 / RG-151 — Aucun objectif : « — » et « 0 / <total> » ; toutes les lignes « N/A » : « — » et « 0 / 0 »')]
    public function testRG150RG151SansObjectifEtToutesNonApplicables(): void
    {
        $ligne = $this->detenue('LVMH', self::LVMH, '700');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');

        $sans = $this->ouvrir();
        self::assertSame('—', self::chiffre($sans, 'chiffre-potentiel'));
        self::assertSame('0 / 2', self::chiffre($sans, 'chiffre-lignes-avec-objectif'));

        $this->objectifs($ligne, null, '770', null, true);
        $this->enregistrerLaSaisie([self::NVIDIA => ['na' => true]]);
        $toutes = $this->ouvrir();
        self::assertSame('—', self::chiffre($toutes, 'chiffre-potentiel'));
        self::assertSame('0 / 0', self::chiffre($toutes, 'chiffre-lignes-avec-objectif'));
    }

    private static function sousLigne(Crawler $page): string
    {
        return $page->filter('#chiffre-lignes-avec-objectif dd.sous-ligne')->text();
    }

    // RG-154 — Pages vides

    #[TestDox('RG-154 — Aucune ligne : seulement « Aucune ligne. Importez un export de votre courtier. », ni chiffres clés, ni tableau, ni bouton, ni date des cours')]
    public function testRG154AucuneLigne(): void
    {
        $page = $this->ouvrir();

        self::assertSame('Aucune ligne. Importez un export de votre courtier.', $page->filter('.vide')->text());
        self::assertCount(0, $page->filter('#chiffres-cles, #objectifs, #formulaire-objectifs, #derniers-cours, button[type="submit"]'));
    }

    #[TestDox('RG-154 — Lignes toutes soldées : seulement « Aucune ligne détenue. » (CA : Lignes toutes soldées)')]
    public function testRG154ToutesSoldees(): void
    {
        $this->soldee('Sanofi', self::SANOFI);

        $page = $this->ouvrir();

        self::assertSame('Aucune ligne détenue.', $page->filter('.vide')->text());
        self::assertCount(0, $page->filter('#chiffres-cles, #objectifs, #formulaire-objectifs, #derniers-cours, button[type="submit"]'));
    }

    #[TestDox('RG-141 / RG-146 — Un seul bouton « Enregistrer », sous le tableau')]
    public function testRG146UnSeulBouton(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $this->detenue('NVIDIA Corp.', self::NVIDIA, '60');

        $page = $this->ouvrir();

        $html = $page->filter('#formulaire-objectifs')->html();
        self::assertSame(['Enregistrer'], $page->filter('#formulaire-objectifs button')->each(static fn (Crawler $b): string => $b->text()));
        self::assertLessThan((int) strpos($html, 'Enregistrer</button>'), (int) strrpos($html, '</table>'));
    }

    // RG-65 et RG-41

    #[TestDox('RG-65 — Ouvrir les objectifs de cours depuis le menu du portefeuille actuel : page affichée, quatre liens, « Objectifs de cours » signalé (CA : Ouvrir les objectifs de cours)')]
    public function testRG65MenuEtPage(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');
        $portefeuille = $this->client->request('GET', '/portefeuille');

        $page = $this->client->click($portefeuille->filter('#menu-objectifs')->link());

        self::assertSame('/objectifs', $this->client->getRequest()->getPathInfo());
        self::assertSame(['Lignes', 'Portefeuille actuel', 'Objectifs de cours', 'Imports'], $page->filter('#menu-lateral nav a')->each(static fn (Crawler $a): string => $a->text()));
        self::assertSame(['Objectifs de cours'], $page->filter('#menu-lateral nav a[aria-current="page"]')->each(static fn (Crawler $a): string => $a->text()));
    }

    #[TestDox('RG-41 — Objectifs de cours saisis directement dans le tableau : champs modifiables, aucun lien ni bouton qui ouvre une boîte de dialogue (CA : Objectifs de cours saisis dans le tableau)')]
    public function testRG41SansBoiteDeDialogue(): void
    {
        $this->detenue('LVMH', self::LVMH, '700');

        $page = $this->ouvrir();

        self::assertCount(3, $page->filter('#objectifs tbody input[type="text"]:not([readonly]):not([disabled])'));
        self::assertCount(0, $page->filter('#objectifs a, a[data-turbo-frame="boite"]'));
    }

    // Outils

    private function divisionSansRatio(string $nom, string $isin, string $cours): Ligne
    {
        $ligne = F::ligne($nom, $isin, $cours, '2026-12-01');
        $import = self::nouvelImport();

        return $this->enregistrer($ligne, [F::achat($ligne, '2026-01-05', '1', '-100', $import), F::division($ligne, '2026-02-01', null, $import)]);
    }

    private function vendre(string $isin): void
    {
        $ligne = $this->ligne($isin);
        $this->enregistrer($ligne, [F::vente($ligne, '2026-03-01', '1', '120', self::nouvelImport())]);
    }

    private function racheter(string $isin): void
    {
        $ligne = $this->ligne($isin);
        $this->enregistrer($ligne, [F::achat($ligne, '2026-04-01', '1', '-100', self::nouvelImport())]);
    }
}
