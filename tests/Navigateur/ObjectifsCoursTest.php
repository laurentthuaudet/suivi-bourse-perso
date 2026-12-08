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
    private const string AIR_LIQUIDE = 'FR0000120073';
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
        $this->ouvrirLeMenu();
        self::assertTrue($this->vrai('const liens = [...document.querySelectorAll("#menu-lateral nav a")]; return liens.length === 4 && liens.every((a) => { const r = a.getBoundingClientRect(); return r.left >= 0 && r.right <= document.documentElement.clientWidth; })'), 'Les quatre liens du menu restent accessibles.');
    }

    #[TestDox('RG-149 / RG-155 — Fourchette dessinée : repères bas, central et haut, point plein du cours dans la barre (maquette) ; cours au-dessus ou sous la fourchette : point hors de la barre, au bord, relié par un trait visible')]
    public function testRG149RG155FourchetteDessinee(): void
    {
        $this->lignes();
        $this->ouvrirLaPage();

        $maquette = $this->positions(self::LVMH);
        self::assertEqualsWithDelta(0.0, $maquette['bas'], 0.01);
        self::assertEqualsWithDelta(0.486, $maquette['central'], 0.01);
        self::assertEqualsWithDelta(1.0, $maquette['haut'], 0.01);
        self::assertEqualsWithDelta(0.229, $maquette['cours'], 0.01);
        self::assertSame(0.0, $maquette['trait'], 'Pas de trait dans la fourchette.');
        self::assertGreaterThan($maquette['hauteurBas'], $maquette['hauteurCentral'], 'Le repère central est plus haut.');
        self::assertGreaterThan($maquette['largeurBas'], $maquette['largeurCentral'], 'Le repère central est plus épais.');

        $dessus = $this->positions(self::NVIDIA);
        self::assertEqualsWithDelta(0.0, $dessus['bas'], 0.01);
        self::assertEqualsWithDelta(0.918, $dessus['haut'], 0.01);
        self::assertEqualsWithDelta(1.0, $dessus['cours'], 0.01);
        self::assertGreaterThan($dessus['pisteDroite'] + 2, $dessus['pointGauche'], 'Le point est séparé de la barre.');
        self::assertGreaterThan(8.0, $dessus['trait'], 'Le trait est visible.');

        $sous = $this->positions(self::AIR_LIQUIDE);
        self::assertEqualsWithDelta(0.0, $sous['cours'], 0.01);
        self::assertEqualsWithDelta(0.139, $sous['bas'], 0.01);
        self::assertEqualsWithDelta(0.557, $sous['central'], 0.01);
        self::assertEqualsWithDelta(1.0, $sous['haut'], 0.01);
        self::assertGreaterThan($sous['pointDroite'] + 2, $sous['pisteGauche'], 'Le point est séparé de la barre.');
        self::assertGreaterThan(8.0, $sous['trait'], 'Le trait est visible.');
    }

    #[TestDox('RG-155 / RG-65 — Écran de 360 pixels : la fourchette garde sa largeur et le point hors de la barre reste entièrement visible dans sa case')]
    public function testRG155Telephone(): void
    {
        $this->lignes();
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => 360, 'height' => 800, 'deviceScaleFactor' => 1, 'mobile' => false]);
        $this->ouvrirLaPage();
        $this->script('const cadre = document.querySelector(".tableau-defilant"); cadre.scrollLeft = cadre.scrollWidth');

        foreach ([self::LVMH, self::NVIDIA, self::AIR_LIQUIDE] as $isin) {
            $mesure = $this->positions($isin);
            self::assertEqualsWithDelta(192.0, $mesure['largeur'], 1.0, $isin);
            self::assertTrue($mesure['pointDansLaCase'], 'Le point est entièrement visible dans la case : '.$isin);
        }
    }

    #[TestDox('RG-149 / RG-155 — Central égal au haut : le repère central est peint par-dessus le repère haut ; le trait s\'arrête au bord de la barre, sous elle')]
    public function testRG149RG155EmpilementDesReperes(): void
    {
        $this->lignes();
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'objectifs-bis-'.bin2hex(random_bytes(4)).'.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        $ligne = new Ligne('FR0000120628', 'BNP Paribas', 'SYM:xpar', new \DateTimeImmutable('2000-01-01'));
        $ligne->enregistrerCours(F::nombre('19.04'), new \DateTimeImmutable('2026-12-01'), F::nombre('19.04'), 'EUR', F::nombre('1'));
        $em->persist($ligne);
        $em->persist(F::achat($ligne, '2026-01-05', '1', '-100', $import));
        $objectif = new ObjectifCours($ligne);
        $objectif->definir(F::nombre('10.8'), F::nombre('46.8'), F::nombre('46.8'), false);
        $em->persist($objectif);
        $em->flush();
        $this->ouvrirLaPage();

        $classes = $this->script(<<<'JS'
            const centre = (element) => { const r = element.getBoundingClientRect(); return [r.left + r.width / 2, r.top + r.height / 2]; };
            const classe = (element) => { const [x, y] = centre(element); return document.elementFromPoint(x, y)?.className; };
            const egal = document.querySelector('tr[data-isin="FR0000120628"]');
            const dessus = document.querySelector('tr[data-isin="US67066G1040"]');
            egal.scrollIntoView({block: 'center'});
            const cadre = document.querySelector('.tableau-defilant');
            cadre.scrollLeft = cadre.scrollWidth;
            const piste = dessus.querySelector('.fourchette-piste').getBoundingClientRect();
            const trait = dessus.querySelector('.fourchette-trait').getBoundingClientRect();
            return {
                central: classe(egal.querySelector('.fourchette-central')),
                bordBarre: document.elementFromPoint(piste.right - 1, piste.top + piste.height / 2)?.className,
                traitApresBarre: document.elementFromPoint(piste.right + 1, trait.top)?.className,
            };
            JS);
        self::assertIsArray($classes);
        self::assertSame('fourchette-central', $classes['central'], 'Le repère central est au premier plan.');
        self::assertSame('fourchette-piste', $classes['bordBarre'], 'Le trait passe sous le bout de la barre.');
        self::assertSame('fourchette-trait', $classes['traitApresBarre'], 'Le trait est visible au-delà de la barre.');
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
    #[TestDox('RG-149 / RG-155 / RG-68 — Barre, repères, trait et point distincts du fond et entre eux dans les deux thèmes ; textes de la ligne « N/A » estompés mais lisibles (contraste d\'au moins 4,5 pour 1)')]
    public function testRG149RG68Themes(string $appareil): void
    {
        $this->lignes();
        $this->theme($appareil);
        $this->ouvrirLaPage();
        $this->cliquer($this->case(self::NVIDIA));
        $this->attendre(fn (): bool => [true, true, true] === $this->lecturesSeules(self::NVIDIA));

        $couleurs = $this->script(<<<'JS'
            const ligne = document.querySelector('tr[data-isin="US67066G1040"]');
            const fond = getComputedStyle(ligne.querySelector('.fourchette-cellule')).backgroundColor;
            const surface = getComputedStyle(document.body).getPropertyValue('--surface').trim();
            const temoin = document.createElement('span');
            temoin.style.color = 'var(--accent)';
            document.body.appendChild(temoin);
            const accent = getComputedStyle(temoin).color;
            temoin.remove();
            return {
                piste: getComputedStyle(ligne.querySelector('.fourchette-piste')).backgroundColor,
                central: getComputedStyle(ligne.querySelector('.fourchette-central')).backgroundColor,
                bas: getComputedStyle(ligne.querySelector('.fourchette-bas')).backgroundColor,
                trait: getComputedStyle(ligne.querySelector('.fourchette-trait')).borderTopColor,
                accent,
                cours: getComputedStyle(ligne.querySelector('.fourchette-cours')).backgroundColor,
                fond, surface,
            };
            JS);
        self::assertIsArray($couleurs);
        self::assertNotSame($couleurs['piste'], $couleurs['central']);
        self::assertNotSame($couleurs['piste'], $couleurs['cours']);
        self::assertNotSame($couleurs['central'], $couleurs['cours']);
        self::assertNotSame($couleurs['fond'], $couleurs['piste']);
        self::assertNotSame($couleurs['piste'], $couleurs['bas']);
        self::assertNotSame($couleurs['central'], $couleurs['bas']);
        self::assertNotSame($couleurs['fond'], $couleurs['bas']);
        self::assertNotSame($couleurs['fond'], $couleurs['trait']);
        self::assertNotSame($couleurs['fond'], $couleurs['cours']);
        self::assertSame($couleurs['accent'], $couleurs['cours'], 'Le point est à la couleur d\'accentuation.');
        self::assertSame([], $this->contrastesInsuffisants(['#objectifs tr.non-applicable .nom', '#objectifs tr.non-applicable .details', '#objectifs tr.non-applicable td.cours', '#objectifs tr.non-applicable td.valeur-actuelle', '#objectifs td.cours']));
    }

    // Aides

    private function ouvrirLaPage(): void
    {
        $this->navigateur->request('GET', '/objectifs');
        $this->attendre(fn (): bool => $this->vrai(self::PAGE_PRETE), 'La page « Objectifs de cours » n\'est pas prête.');
    }

    /**
     * Trois lignes : LVMH aux objectifs de la maquette, NVIDIA Corp. avec un cours au-dessus de son objectif haut, Air Liquide sous son objectif bas.
     */
    private function lignes(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'objectifs-'.bin2hex(random_bytes(4)).'.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        foreach ([[self::LVMH, 'LVMH', '19.04', '10.8', '28.3', '46.8'], [self::NVIDIA, 'NVIDIA Corp.', '50', '10.8', '28.3', '46.8'], [self::AIR_LIQUIDE, 'Air Liquide', '5', '10.8', '28.3', '46.8']] as [$isin, $nom, $cours, $bas, $central, $haut]) {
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
     * Positions des repères bas, central, haut et du point du cours le long de la fourchette (0 à 1), longueur du trait (pixels),
     * gabarit des repères, bords de la barre et du point, largeur de la fourchette, et point entièrement visible dans sa case.
     *
     * @return array{bas: float, central: float, haut: float, cours: float, trait: float, largeur: float, hauteurBas: float, hauteurCentral: float, largeurBas: float, largeurCentral: float, pisteGauche: float, pisteDroite: float, pointGauche: float, pointDroite: float, pointDansLaCase: bool}
     */
    private function positions(string $isin): array
    {
        $mesure = $this->script(\sprintf(<<<'JS'
            const ligne = document.querySelector(%s);
            const fourchette = ligne.querySelector('.fourchette').getBoundingClientRect();
            const case_ = ligne.querySelector('.fourchette-cellule').getBoundingClientRect();
            const rect = (selecteur) => ligne.querySelector(selecteur)?.getBoundingClientRect();
            const milieu = (selecteur) => { const r = rect(selecteur); return (r.left + r.width / 2 - fourchette.left) / fourchette.width; };
            const piste = rect('.fourchette-piste');
            const point = rect('.fourchette-cours');
            const trait = rect('.fourchette-trait');
            return {
                bas: milieu('.fourchette-bas'), central: milieu('.fourchette-central'), haut: milieu('.fourchette-haut'), cours: milieu('.fourchette-cours'),
                trait: trait ? trait.width : 0, largeur: fourchette.width,
                hauteurBas: rect('.fourchette-bas').height, hauteurCentral: rect('.fourchette-central').height,
                largeurBas: rect('.fourchette-bas').width, largeurCentral: rect('.fourchette-central').width,
                pisteGauche: piste.left, pisteDroite: piste.right, pointGauche: point.left, pointDroite: point.right,
                pointDansLaCase: point.left >= case_.left && point.right <= case_.right,
            };
            JS, $this->ligneJs($isin)));
        self::assertIsArray($mesure);
        foreach (['bas', 'central', 'haut', 'cours', 'trait', 'largeur', 'hauteurBas', 'hauteurCentral', 'largeurBas', 'largeurCentral', 'pisteGauche', 'pisteDroite', 'pointGauche', 'pointDroite'] as $cle) {
            self::assertIsNumeric($mesure[$cle] ?? null, $cle);
        }

        return [
            'bas' => (float) $mesure['bas'], 'central' => (float) $mesure['central'], 'haut' => (float) $mesure['haut'], 'cours' => (float) $mesure['cours'],
            'trait' => (float) $mesure['trait'], 'largeur' => (float) $mesure['largeur'],
            'hauteurBas' => (float) $mesure['hauteurBas'], 'hauteurCentral' => (float) $mesure['hauteurCentral'],
            'largeurBas' => (float) $mesure['largeurBas'], 'largeurCentral' => (float) $mesure['largeurCentral'],
            'pisteGauche' => (float) $mesure['pisteGauche'], 'pisteDroite' => (float) $mesure['pisteDroite'],
            'pointGauche' => (float) $mesure['pointGauche'], 'pointDroite' => (float) $mesure['pointDroite'],
            'pointDansLaCase' => true === $mesure['pointDansLaCase'],
        ];
    }
}
