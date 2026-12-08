<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\ObjectifCours;
use App\Enum\TypeImport;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Page « Objectifs de cours » dans un vrai Chrome : coche « N/A » (champs inactifs aussitôt, objectifs conservés à l'enregistrement),
 * écran de 360 pixels, fourchette dessinée au bon endroit (RG-141, RG-147, RG-149, RG-65, RG-68).
 */
final class ObjectifsCoursTest extends NavigateurTestCase
{
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';
    /** Le contrôleur Stimulus charge son code à la demande et marque le cadre du tableau une fois connecté. */
    private const string PAGE_PRETE = 'return document.querySelector("#objectifs") !== null && document.querySelector("[data-controller=objectifs]")?.dataset.pret === "true"';

    protected function setUp(): void
    {
        parent::setUp();
        $this->reduireLesAnimations();
    }

    protected function tearDown(): void
    {
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        parent::tearDown();
    }

    #[TestDox('RG-147 — Cocher « N/A » rend aussitôt les trois champs non modifiables (lecture seule, jamais désactivés) sans appel au serveur ; décocher les rend modifiables, objectifs conservés')]
    public function testRG147CocheRendLesChampsInactifs(): void
    {
        $this->lignes();
        $this->ouvrirLaPage();
        self::assertSame([false, false, false], $this->lecturesSeules(self::LVMH));

        $this->cliquer($this->case(self::LVMH));

        $this->attendre(fn (): bool => [true, true, true] === $this->lecturesSeules(self::LVMH), 'Les champs ne sont pas passés en lecture seule.');
        self::assertSame([false, false, false], $this->desactives(self::LVMH), 'Un champ désactivé ne serait pas envoyé : il serait lu comme vidé.');
        self::assertTrue($this->vrai(\sprintf('return document.querySelector(%s).classList.contains("non-applicable")', $this->ligneJs(self::LVMH))), 'La ligne est estompée.');
        self::assertSame(['10,8', '28,3', '46,8'], $this->valeurs(self::LVMH), 'Les objectifs restent affichés.');
        self::assertSame('+48,63 %', $this->script(\sprintf('return document.querySelector(%s + " td.ecart").textContent.trim()', $this->ligneJs(self::LVMH))), 'L\'écart ne change qu\'à l\'enregistrement (RG-146).');

        $this->cliquer($this->case(self::LVMH));

        $this->attendre(fn (): bool => [false, false, false] === $this->lecturesSeules(self::LVMH), 'Les champs ne sont pas redevenus modifiables.');
        self::assertFalse($this->vrai(\sprintf('return document.querySelector(%s).classList.contains("non-applicable")', $this->ligneJs(self::LVMH))));
        self::assertSame(['10,8', '28,3', '46,8'], $this->valeurs(self::LVMH));
    }

    #[TestDox('RG-147 — Enregistrer une ligne cochée « N/A » conserve ses objectifs (le piège « disabled ») ; la ligne est estompée, sans écart ni fourchette, après l\'enregistrement ; décochée, elle les retrouve')]
    public function testRG147EnregistrementDUneLigneCochee(): void
    {
        $this->lignes();
        $this->ouvrirLaPage();
        $this->cliquer($this->case(self::LVMH));
        $this->attendre(fn (): bool => [true, true, true] === $this->lecturesSeules(self::LVMH));

        $this->enregistrer();

        self::assertSame([['10.8000', '28.3000', '46.8000', true]], $this->rangees(self::LVMH));
        self::assertSame([true, true, true], $this->lecturesSeules(self::LVMH));
        self::assertSame('', $this->script(\sprintf('return document.querySelector(%s + " td.ecart").textContent.trim()', $this->ligneJs(self::LVMH))));
        self::assertFalse($this->vrai(\sprintf('return document.querySelector(%s + " .fourchette") !== null', $this->ligneJs(self::LVMH))));

        $this->cliquer($this->case(self::LVMH));
        $this->attendre(fn (): bool => [false, false, false] === $this->lecturesSeules(self::LVMH));
        $this->enregistrer();

        self::assertSame([['10.8000', '28.3000', '46.8000', false]], $this->rangees(self::LVMH));
        self::assertSame('+48,63 %', $this->script(\sprintf('return document.querySelector(%s + " td.ecart").textContent.trim()', $this->ligneJs(self::LVMH))));
    }

    #[TestDox('RG-147 — Saisie dans un champ, coche « N/A » puis enregistrement : la saisie est enregistrée avec la coche ; un champ cliqué n\'est plus modifiable une fois la ligne cochée')]
    public function testRG147SaisieEtCoche(): void
    {
        $this->lignes();
        $this->ouvrirLaPage();
        $champ = $this->pilote()->findElement(WebDriverBy::cssSelector($this->ligneJs(self::NVIDIA, false).' td.objectif-central input'));
        $champ->clear();
        $champ->sendKeys('40,5');
        $this->cliquer($this->case(self::NVIDIA));
        $this->attendre(fn (): bool => [true, true, true] === $this->lecturesSeules(self::NVIDIA));
        $champ->sendKeys('99');

        $this->enregistrer();

        self::assertSame([['10.8000', '40.5000', '46.8000', true]], $this->rangees(self::NVIDIA));
    }

    #[TestDox('RG-141 / RG-65 — Écran de 360 pixels : la page ne défile pas horizontalement, le tableau défile dans son cadre avec ses neuf colonnes accessibles, les quatre liens du menu sont accessibles')]
    public function testRG141Telephone(): void
    {
        $this->lignes();
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => 360, 'height' => 800, 'deviceScaleFactor' => 1, 'mobile' => false]);

        $this->ouvrirLaPage();

        self::assertFalse($this->vrai('return document.documentElement.scrollWidth > document.documentElement.clientWidth'), 'La page ne défile pas horizontalement.');
        self::assertTrue($this->vrai('const cadre = document.querySelector(".tableau-defilant"); return cadre.scrollWidth > cadre.clientWidth'), 'Le tableau défile dans son cadre.');
        self::assertTrue($this->vrai('const cadre = document.querySelector(".tableau-defilant"); const droite = cadre.getBoundingClientRect().right; return cadre.getBoundingClientRect().left >= 0 && droite <= document.documentElement.clientWidth'), 'Le cadre tient dans l\'écran.');
        self::assertSame(9, $this->script('return document.querySelectorAll("#objectifs thead th").length'));
        $this->script('const cadre = document.querySelector(".tableau-defilant"); cadre.scrollLeft = cadre.scrollWidth');
        self::assertTrue($this->vrai('const colonne = document.querySelector("#objectifs thead th:last-child").getBoundingClientRect(); const cadre = document.querySelector(".tableau-defilant").getBoundingClientRect(); return colonne.right <= cadre.right + 1'), 'La dernière colonne est accessible.');
        self::assertTrue($this->vrai('const liens = [...document.querySelectorAll("header nav a")]; return liens.length === 4 && liens.every((a) => { const r = a.getBoundingClientRect(); return r.left >= 0 && r.right <= document.documentElement.clientWidth; })'), 'Les quatre liens du menu restent accessibles.');
    }

    #[TestDox('RG-149 — Fourchette de la maquette dessinée : piste, trait central vers 49 % et point du cours vers 23 % de sa longueur ; cours hors fourchette : point évidé à l\'extrémité')]
    public function testRG149FourchetteDessinee(): void
    {
        $this->lignes();
        $this->ouvrirLaPage();

        $maquette = $this->positions(self::LVMH);
        $hors = $this->positions(self::NVIDIA);

        self::assertEqualsWithDelta(0.486, $maquette['central'], 0.01);
        self::assertEqualsWithDelta(0.229, $maquette['cours'], 0.01);
        self::assertFalse($maquette['hors'], 'Le point est plein dans la fourchette.');
        self::assertEqualsWithDelta(1.0, $hors['cours'], 0.01);
        self::assertTrue($hors['hors'], 'Le point est évidé hors de la fourchette.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function themes(): iterable
    {
        yield 'RG-68 — appareil clair' => ['light'];
        yield 'RG-68 — appareil sombre' => ['dark'];
    }

    #[DataProvider('themes')]
    #[TestDox('RG-149 / RG-68 — Barre, trait et point distincts du fond et entre eux dans les deux thèmes ; textes de la ligne « N/A » estompés mais lisibles (contraste d\'au moins 4,5 pour 1)')]
    public function testRG149RG68Themes(string $appareil): void
    {
        $this->lignes();
        $this->theme($appareil);
        $this->ouvrirLaPage();
        $this->cliquer($this->case(self::NVIDIA));
        $this->attendre(fn (): bool => [true, true, true] === $this->lecturesSeules(self::NVIDIA));

        $couleurs = $this->script(<<<'JS'
            const ligne = document.querySelector('tr[data-isin="FR0000121014"]');
            const fond = getComputedStyle(ligne.querySelector('.fourchette-cellule')).backgroundColor;
            const surface = getComputedStyle(document.body).getPropertyValue('--surface').trim();
            return {
                piste: getComputedStyle(ligne.querySelector('.fourchette-piste')).backgroundColor,
                central: getComputedStyle(ligne.querySelector('.fourchette-central')).backgroundColor,
                cours: getComputedStyle(ligne.querySelector('.fourchette-cours')).backgroundColor,
                borduresCours: getComputedStyle(ligne.querySelector('.fourchette-cours')).borderTopColor,
                fond, surface,
            };
            JS);
        self::assertIsArray($couleurs);
        self::assertNotSame($couleurs['piste'], $couleurs['central']);
        self::assertNotSame($couleurs['piste'], $couleurs['cours']);
        self::assertNotSame($couleurs['central'], $couleurs['cours']);
        self::assertNotSame($couleurs['fond'], $couleurs['piste']);
        self::assertSame([], $this->contrastesInsuffisants(['#objectifs tr.non-applicable .nom', '#objectifs tr.non-applicable .details', '#objectifs tr.non-applicable td.cours', '#objectifs tr.non-applicable td.valeur-actuelle', '#objectifs td.cours']));
    }

    // Aides

    private function ouvrirLaPage(): void
    {
        $this->navigateur->request('GET', '/objectifs');
        $this->attendre(fn (): bool => $this->vrai(self::PAGE_PRETE), 'La page « Objectifs de cours » n\'est pas prête.');
    }

    /**
     * Deux lignes : LVMH aux objectifs de la maquette, NVIDIA Corp. avec un cours au-dessus de son objectif haut.
     */
    private function lignes(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'objectifs-'.bin2hex(random_bytes(4)).'.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        foreach ([[self::LVMH, 'LVMH', '19.04', '10.8', '28.3', '46.8'], [self::NVIDIA, 'NVIDIA Corp.', '50', '10.8', '28.3', '46.8']] as [$isin, $nom, $cours, $bas, $central, $haut]) {
            $ligne = new Ligne($isin, $nom, 'SYM:xpar', new \DateTimeImmutable('2000-01-01'));
            $ligne->enregistrerCours(F::nombre($cours), new \DateTimeImmutable('2026-12-01'), F::nombre($cours), 'EUR', F::nombre('1'));
            $em->persist($ligne);
            $em->persist(F::achat($ligne, '2026-01-05', '1', '-100', $import));
            $objectif = new ObjectifCours($ligne);
            $objectif->definir(F::nombre($bas), F::nombre($central), F::nombre($haut), false);
            $em->persist($objectif);
        }
        $em->flush();
    }

    private function ligneJs(string $isin, bool $guillemets = true): string
    {
        $selecteur = \sprintf('#objectifs tr[data-isin="%s"]', $isin);

        return $guillemets ? json_encode($selecteur, \JSON_THROW_ON_ERROR) : $selecteur;
    }

    private function case(string $isin): string
    {
        return \sprintf('#objectifs tr[data-isin="%s"] input[type="checkbox"]', $isin);
    }

    /**
     * @return list<bool>
     */
    private function lecturesSeules(string $isin): array
    {
        return $this->booleens(\sprintf('return [...document.querySelectorAll(%s + " input[type=text]")].map((c) => c.readOnly)', $this->ligneJs($isin)));
    }

    /**
     * @return list<bool>
     */
    private function desactives(string $isin): array
    {
        return $this->booleens(\sprintf('return [...document.querySelectorAll(%s + " input[type=text]")].map((c) => c.disabled)', $this->ligneJs($isin)));
    }

    /**
     * @return list<string>
     */
    private function valeurs(string $isin): array
    {
        $valeurs = $this->script(\sprintf('return [...document.querySelectorAll(%s + " input[type=text]")].map((c) => c.value)', $this->ligneJs($isin)));

        return \is_array($valeurs) ? array_map(static fn (mixed $v): string => \is_string($v) ? $v : '', array_values($valeurs)) : [];
    }

    /**
     * @return list<bool>
     */
    private function booleens(string $js): array
    {
        $valeurs = $this->script($js);

        return \is_array($valeurs) ? array_map(static fn (mixed $v): bool => true === $v, array_values($valeurs)) : [];
    }

    private function vrai(string $js): bool
    {
        return true === $this->script($js);
    }

    private function enregistrer(): void
    {
        // La page enregistrée remplace le corps (Turbo) : le repère posé avant le clic disparaît avec l'ancien corps.
        $this->script('document.body.dataset.avantEnregistrement = "1"');
        $this->cliquer('#formulaire-objectifs button[type="submit"]');
        $this->attendre(fn (): bool => $this->vrai('return document.body.dataset.avantEnregistrement === undefined'), 'La page enregistrée n\'a pas remplacé la page.');
        $this->attendreMessageDeLaPage('Objectifs enregistrés.');
        $this->attendre(fn (): bool => $this->vrai(self::PAGE_PRETE));
    }

    /**
     * @return list<array{?string, ?string, ?string, bool}>
     */
    private function rangees(string $isin): array
    {
        $rangees = $this->connexion()->fetchAllAssociative('SELECT o.bas, o.central, o.haut, o.non_applicable FROM objectif_cours o JOIN ligne l ON l.id = o.ligne_id WHERE l.isin = :isin', ['isin' => $isin]);

        return array_map(static fn (array $r): array => [
            self::texteOuNul($r['bas']),
            self::texteOuNul($r['central']),
            self::texteOuNul($r['haut']),
            (bool) $r['non_applicable'],
        ], $rangees);
    }

    private static function texteOuNul(mixed $valeur): ?string
    {
        return null === $valeur ? null : (\is_string($valeur) || \is_int($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Valeur illisible.'));
    }

    /**
     * Position du trait central et du point du cours le long de la piste (0 à 1), et point évidé ou non.
     *
     * @return array{central: float, cours: float, hors: bool}
     */
    private function positions(string $isin): array
    {
        $mesure = $this->script(\sprintf(<<<'JS'
            const ligne = document.querySelector(%s);
            const piste = ligne.querySelector('.fourchette-piste').getBoundingClientRect();
            const milieu = (selecteur) => { const r = ligne.querySelector(selecteur).getBoundingClientRect(); return (r.left + r.width / 2 - piste.left) / piste.width; };
            return { central: milieu('.fourchette-central'), cours: milieu('.fourchette-cours'), hors: ligne.querySelector('.fourchette-cours').classList.contains('hors') };
            JS, $this->ligneJs($isin)));
        self::assertIsArray($mesure);
        self::assertIsNumeric($mesure['central']);
        self::assertIsNumeric($mesure['cours']);

        return ['central' => (float) $mesure['central'], 'cours' => (float) $mesure['cours'], 'hors' => true === $mesure['hors']];
    }
}
