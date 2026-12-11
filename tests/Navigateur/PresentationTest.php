<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Enum\TypeImport;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Présentation dans un vrai Chrome : écran de 360 pixels (RG-67), thème clair ou sombre de l'appareil et contrastes (RG-68),
 * boutons et sélection au clavier (RG-66).
 */
final class PresentationTest extends NavigateurTestCase
{
    protected function tearDown(): void
    {
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        parent::tearDown();
    }

    #[TestDox('RG-67 — Liste des lignes à 360 px, nom de 255 caractères : coupé sur plusieurs lignes, la page ne défile pas, le tableau défile dans son cadre jusqu\'à « Écart avec le CW8 » et le nom reste visible')]
    public function testRG67ListeDesLignesSurTelephone(): void
    {
        $this->portefeuille();
        $this->ecran(360);
        $this->navigateur->request('GET', '/');
        $this->attendreFrisePortefeuille();

        self::assertFalse($this->pageDefile(), 'La page ne défile pas horizontalement.');
        self::assertGreaterThan(2, $this->nombreDeLignesDuNom(), 'Le nom de 255 caractères est coupé sur plusieurs lignes.');

        $this->script('const c = document.querySelector(".tableau-defilant"); c.scrollLeft = c.scrollWidth;');
        $resultat = $this->script(<<<'JS'
            const cadre = document.querySelector('.tableau-defilant').getBoundingClientRect();
            const derniere = document.querySelector('#lignes thead th:last-child').getBoundingClientRect();
            const nom = document.querySelector('#lignes td.instrument a').getBoundingClientRect();
            return {
                derniereVisible: derniere.left >= cadre.left && derniere.right <= cadre.right + 1,
                nomVisible: nom.left >= cadre.left && nom.right <= cadre.left + cadre.width,
                pageDecalee: window.scrollX,
                defileDansLeCadre: document.querySelector('.tableau-defilant').scrollLeft > 0,
            };
            JS);
        self::assertIsArray($resultat);
        self::assertTrue($resultat['derniereVisible'], '« Écart avec le CW8 » est accessible dans le cadre.');
        self::assertTrue($resultat['nomVisible'], 'Le nom de l\'instrument reste visible pendant le défilement.');
        self::assertTrue($resultat['defileDansLeCadre']);
        self::assertSame(0, $resultat['pageDecalee']);
    }

    #[TestDox('RG-41 / RG-130 (C12) — La largeur de la barre de défilement est remesurée au redimensionnement de la fenêtre (changement de zoom)')]
    public function testLargeurDeBarreRemesureeAuRedimensionnement(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->attendre(fn (): bool => '' !== $this->script('return document.documentElement.style.getPropertyValue("--barre-defilement")'), 'La largeur de la barre n\'est pas mesurée.');
        $mesuree = $this->script('return document.documentElement.style.getPropertyValue("--barre-defilement")');
        $this->script('document.documentElement.style.setProperty("--barre-defilement", "999px")');

        $this->script('window.dispatchEvent(new Event("resize"))');

        self::assertSame($mesuree, $this->script('return document.documentElement.style.getPropertyValue("--barre-defilement")'));
    }

    #[TestDox('RG-67 — Page « Imports » et historique à 360 px, noms de fichier et d\'instrument de 255 caractères : la page ne défile pas horizontalement')]
    #[DataProvider('pagesEtroites')]
    public function testRG67PagesSurTelephone(string $page): void
    {
        $ligne = $this->portefeuille();
        $this->ecran(360);
        $this->navigateur->request('GET', str_replace('{ligne}', (string) $ligne->getId(), $page));
        $this->attendreFrisePortefeuille();

        self::assertFalse($this->pageDefile());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pagesEtroites(): iterable
    {
        yield 'RG-67 — page « Imports »' => ['/imports'];
        yield 'RG-67 — historique d\'une ligne' => ['/ligne/{ligne}'];
    }

    #[TestDox('RG-67 — Boîtes de dialogue à 360 px : contenu et boutons accessibles dans la fenêtre')]
    #[DataProvider('boitesDuNavigateur')]
    public function testRG67BoitesSurTelephone(string $boite): void
    {
        $this->portefeuille();
        $b = $this->preparerBoite($boite);
        $this->ecran(360);
        $this->ouvrir($b);
        $this->attendreFrisePortefeuille();

        self::assertFalse($this->pageDefile());
        $dedans = $this->script(<<<'JS'
            const boite = document.querySelector('dialog[data-controller=boite][open]').getBoundingClientRect();
            const dansLaFenetre = (r) => r.left >= 0 && r.right <= window.innerWidth && r.top >= 0 && r.bottom <= window.innerHeight;
            const action = document.querySelector('dialog[data-controller=boite][open] [data-boite-action]').getBoundingClientRect();
            const annuler = document.querySelector('dialog[data-controller=boite][open] #annuler').getBoundingClientRect();
            return dansLaFenetre(boite) && dansLaFenetre(action) && dansLaFenetre(annuler)
                && action.left >= boite.left && action.right <= boite.right && annuler.left >= boite.left && annuler.right <= boite.right;
            JS);
        self::assertTrue($dedans);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function boitesDuNavigateur(): iterable
    {
        yield 'RG-67 — boîte d\'import' => ['import'];
        yield 'RG-67 — boîte de suppression' => ['suppression'];
        yield 'RG-67 — boîte du ratio' => ['ratio'];
    }

    #[TestDox('RG-68 — Appareil en thème sombre : texte clair sur fond sombre, gains en vert ou en rouge lisibles ; thème clair : l\'inverse')]
    public function testRG68ThemeSombreEtClair(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');

        $this->theme('dark');
        $sombre = $this->luminances();
        $this->theme('light');
        $clair = $this->luminances();

        self::assertLessThan(0.1, $sombre['fond'], 'Fond sombre.');
        self::assertGreaterThan(0.6, $sombre['texte'], 'Texte clair sur fond sombre.');
        self::assertGreaterThan(0.6, $clair['fond'], 'Fond clair.');
        self::assertLessThan(0.1, $clair['texte'], 'Texte sombre sur fond clair.');
    }

    #[TestDox('RG-68 — Changement de thème de l\'appareil, page ouverte : la page suit, sans rechargement')]
    public function testRG68ChangementDeThemeSansRechargement(): void
    {
        $this->portefeuille();
        $this->theme('light');
        $this->navigateur->request('GET', '/');
        $this->script('window.__marque = "page ouverte"');
        $fondClair = $this->luminances()['fond'];

        $this->theme('dark');
        $this->attendre(fn (): bool => $this->luminances()['fond'] < 0.1, 'La page ne suit pas le thème sombre.');

        self::assertSame('page ouverte', $this->script('return window.__marque'), 'La page n\'a pas été rechargée.');
        self::assertGreaterThan(0.6, $fondClair);
    }

    #[TestDox('RG-68 — Contraste d\'au moins 4,5 pour 1 dans les deux thèmes : texte, gains verts et rouges, messages, boutons, menu, boîtes de dialogue et champs')]
    #[DataProvider('themes')]
    public function testRG68Contrastes(string $theme): void
    {
        $this->controlerLesContrastes($theme, null);
    }

    #[TestDox('RG-68 — Mêmes contrastes avec un thème choisi opposé au réglage de l\'appareil (RG-91), y compris le libellé et le texte du champ « Thème »')]
    #[DataProvider('themesChoisis')]
    public function testRG68ContrastesThemeChoisi(string $appareil, string $choix): void
    {
        $this->controlerLesContrastes($appareil, $choix);
    }

    private function controlerLesContrastes(string $theme, ?string $choix): void
    {
        $this->portefeuille();
        $this->theme($theme);
        if (null !== $choix) {
            $this->retenirLeChoix($choix);
        }
        $this->navigateur->request('GET', '/');
        $this->script(<<<'JS'
            for (const type of ['succes', 'avertissement', 'erreur']) {
                const p = document.createElement('p');
                p.className = 'message message-' + type;
                p.textContent = 'Message ' + type;
                document.getElementById('messages').append(p);
            }
            JS);

        $insuffisants = $this->contrastesInsuffisants([
            'body', 'h1', '.marque', '#menu-lateral nav a', '#menu-lateral nav a[aria-current="page"]', '.sous-titre',
            '.chiffre dt', '.chiffre dd', '.chiffre dd.positif, .chiffre dd.negatif',
            'th', 'td.instrument a', '.details', 'td.nombre', 'td.gain.positif', 'td.gain.negatif', 'td.performance.positif', 'td.performance.negatif', 'td.rendement.positif', 'td.rendement.negatif',
            '.pastille.detenue', '.pastille.soldee',
            '.moins-d-un-an', '.cours-ancien',
            '.message-succes', '.message-avertissement', '.message-erreur',
            'button.importer', '#formulaire-actualisation button',
            '.theme label', '.theme select',
        ]);

        $this->enregistrerDivision(null, '2024-06-10', 'FR0000000088');
        $this->navigateur->request('GET', '/');
        $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisants(['td.statut .a-renseigner', '.chiffre dd'])];

        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();
        $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisants([
            'dialog[data-controller=boite][open]', 'dialog[data-controller=boite][open] h1', 'dialog[data-controller=boite][open] label', 'dialog[data-controller=boite][open] [data-boite-action]', 'dialog[data-controller=boite][open] #annuler',
        ])];
        $this->echap();

        $this->navigateur->request('GET', '/imports');
        $this->cliquerOuvreur('button.supprimer');
        $this->attendreBoiteOuverte();
        $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisants([
            'dialog[data-controller=boite][open] #confirmation', 'dialog[data-controller=boite][open] [data-boite-action]',
        ])];
        $this->echap();

        [$ligne] = $this->enregistrerDivision(null, '2024-06-10', 'FR0000000077');
        $this->navigateur->request('GET', '/ligne/'.$ligne->getId());
        $this->cliquerOuvreur('button.ratio');
        $this->attendreBoiteOuverte();
        $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisants(['dialog[data-controller=boite][open] input[type=text]', 'dialog[data-controller=boite][open] label'])];

        self::assertSame([], $insuffisants, 'Contrastes inférieurs à 4,5 pour 1 (thème '.$theme.', choix '.($choix ?? 'aucun').').');
    }

    /**
     * Réglage de l'appareil et choix à l'opposé (RG-91).
     *
     * @return iterable<string, array{string, string}>
     */
    public static function themesChoisis(): iterable
    {
        yield 'RG-68 — « Sombre » choisi, appareil clair' => ['light', 'sombre'];
        yield 'RG-68 — « Clair » choisi, appareil sombre' => ['dark', 'clair'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function themes(): iterable
    {
        yield 'RG-68 — thème clair' => ['light'];
        yield 'RG-68 — thème sombre' => ['dark'];
    }

    #[TestDox('RG-66 — « Confirmer la suppression » franchement rouge dans les deux thèmes (C7)')]
    #[DataProvider('themes')]
    public function testRG66ConfirmerRouge(string $theme): void
    {
        $this->theme($theme);
        $b = $this->preparerBoite('suppression');
        $this->ouvrir($b);

        $rouge = $this->script('const [r, g, b] = getComputedStyle(document.querySelector("dialog[data-controller=boite][open] [data-boite-action]")).backgroundColor.match(/\d+/g).map(Number); return r >= 180 && g < 90 && b < 90;');

        self::assertTrue($rouge);
    }

    #[TestDox('RG-66 — « Importer » se distingue de « Actualiser les cours » ; « Confirmer la suppression » est rouge ; « Annuler » est sélectionné à l\'ouverture et la sélection au clavier est visible')]
    public function testRG66BoutonsEtSelectionAuClavier(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $fonds = $this->script(<<<'JS'
            return [
                getComputedStyle(document.querySelector('button.importer')).backgroundColor,
                getComputedStyle(document.querySelector('#formulaire-actualisation button')).backgroundColor,
            ];
            JS);
        self::assertIsArray($fonds);
        self::assertNotSame($fonds[0], $fonds[1], '« Importer » est mis en avant.');

        $this->navigateur->request('GET', '/imports');
        $this->cliquerOuvreur('button.supprimer');
        $this->attendreBoiteOuverte();

        self::assertSame('annuler', $this->elementActif(), '« Annuler » est sélectionné à l\'ouverture (RG-45).');
        $rouge = $this->script('const [r, g, b] = getComputedStyle(document.querySelector("dialog[data-controller=boite][open] [data-boite-action]")).backgroundColor.match(/\d+/g).map(Number); return r >= 180 && g < 90 && b < 90;');
        self::assertTrue($rouge, '« Confirmer la suppression » est franchement rouge.');

        // Annuler, puis la sortie de la page, puis « Confirmer la suppression », puis de nouveau « Annuler » : atteint au clavier.
        foreach (range(1, 3) as $unused) {
            $this->pilote()->switchTo()->activeElement()->sendKeys(WebDriverKeys::TAB);
        }
        self::assertSame('annuler', $this->elementActif(), 'Le focus est revenu sur « Annuler », au clavier.');
        $contour = $this->script('const s = getComputedStyle(document.activeElement); return [s.outlineStyle, parseFloat(s.outlineWidth)];');
        self::assertIsArray($contour);
        self::assertNotSame('none', $contour[0], 'La sélection au clavier est visible.');
        self::assertGreaterThanOrEqual(2.0, $contour[1]);
    }

    #[TestDox('RG-67 — Page de secours de la suppression à 360 px, nom de fichier de 255 caractères : coupé sur plusieurs lignes, ni la page ni le contenu ne défilent horizontalement (C1)')]
    public function testRG67PageDeSecoursDeLaSuppression(): void
    {
        $import = $this->enregistrerImport(str_repeat('f', 255));
        $this->ecran(360);
        $this->navigateur->request('GET', '/imports/'.$import->getId().'/suppression');

        self::assertFalse($this->pageDefile());
        $resultat = $this->script(<<<'JS'
            const texte = document.querySelector('#confirmation');
            const contenu = document.querySelector('.boite-contenu');
            return {
                lignes: Math.round(texte.getBoundingClientRect().height / parseFloat(getComputedStyle(texte).lineHeight)),
                contenuDefile: contenu.scrollWidth > contenu.clientWidth,
            };
            JS);
        self::assertIsArray($resultat);
        self::assertGreaterThan(4, $resultat['lignes'], 'Le nom du fichier est coupé sur plusieurs lignes.');
        self::assertFalse($resultat['contenuDefile'], 'Le contenu ne défile pas horizontalement.');
    }

    #[TestDox('RG-67 / RG-109 — Liste à 360 px : « (division à renseigner) » passe à la ligne, la colonne « Statut » reste étroite (C5)')]
    public function testRG67ColonneStatutEtroite(): void
    {
        $this->enregistrerDivision(null, '2024-06-10', 'FR0000000088');
        $this->ecran(360);
        $this->navigateur->request('GET', '/');

        $largeur = $this->script('return Math.round(document.querySelector("#lignes td.statut").getBoundingClientRect().width)');

        self::assertIsInt($largeur);
        self::assertLessThanOrEqual(150, $largeur);
    }

    #[TestDox('RG-68 — Pendant « Traitement en cours. », dans les trois boîtes et les deux thèmes : message, titre, texte, libellés et valeurs des champs gardent 4,5 pour 1, seuls les boutons sont estompés (C2)')]
    #[DataProvider('boitesEtThemes')]
    public function testRG68PendantLeTraitement(string $boite, string $theme): void
    {
        $this->controlerLeTraitement($boite, $theme, null);
    }

    #[TestDox('RG-68 — Pendant « Traitement en cours. » (RG-49), avec un thème choisi opposé au réglage de l\'appareil (RG-91) : mêmes contrastes, seuls les boutons sont estompés')]
    #[DataProvider('boitesEtThemesChoisis')]
    public function testRG68PendantLeTraitementThemeChoisi(string $boite, string $appareil, string $choix): void
    {
        $this->controlerLeTraitement($boite, $appareil, $choix);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function boitesEtThemesChoisis(): iterable
    {
        foreach (['import', 'suppression', 'ratio'] as $boite) {
            foreach (self::themesChoisis() as $nom => [$appareil, $choix]) {
                yield \sprintf('%s, boîte %s', $nom, $boite) => [$boite, $appareil, $choix];
            }
        }
    }

    private function controlerLeTraitement(string $boite, string $theme, ?string $choix): void
    {
        $this->portefeuille();
        $b = $this->preparerBoite($boite);
        $this->theme($theme);
        if (null !== $choix) {
            $this->retenirLeChoix($choix);
        }
        $this->ouvrir($b);
        if ('import' === $boite) {
            $this->choisirFichier($this->exportEuros());
        } elseif ('ratio' === $boite) {
            $this->saisirLeRatio('55');
        }
        $this->ralentirLeReseau(3000);

        $this->agir();
        $this->attendreMessageBoite('Traitement en cours.');

        self::assertTrue($this->cadreInerte());
        $textes = ['dialog[data-controller=boite][open] [role=status]', 'dialog[data-controller=boite][open] h1'];
        // Le nom du fichier choisi (valeur du champ fichier) et la valeur du champ du ratio gardent 4,5 pour 1 : seul le bouton du champ fichier est estompé.
        $textes = [...$textes, ...match ($boite) {
            'suppression' => ['dialog[data-controller=boite][open] #confirmation'],
            'import' => ['dialog[data-controller=boite][open] label', 'dialog[data-controller=boite][open] input[type=file]'],
            default => ['dialog[data-controller=boite][open] input[type=text]', 'dialog[data-controller=boite][open] label'],
        }];
        self::assertSame([], $this->contrastesInsuffisants($textes), 'Texte de la boîte pendant le traitement.');
        $opacites = $this->script('return [...document.querySelectorAll("dialog[data-controller=boite][open] button")].map((b) => Number(getComputedStyle(b).opacity)).concat([Number(getComputedStyle(document.querySelector("dialog[data-controller=boite][open] [role=status]")).opacity), Number(getComputedStyle(document.querySelector("dialog[data-controller=boite][open] h1")).opacity)])');
        self::assertIsArray($opacites);
        self::assertSame([1, 1], \array_slice($opacites, -2), 'Message et titre ne sont pas estompés.');
        foreach (\array_slice($opacites, 0, -2) as $opacite) {
            self::assertLessThan(1, $opacite, 'Les boutons sont estompés.');
        }

        // L'action se poursuit côté serveur : on attend la fin avant d'effacer la base pour le test suivant.
        $this->attendreBoiteFermee();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function boitesEtThemes(): iterable
    {
        foreach (['import', 'suppression', 'ratio'] as $boite) {
            foreach (['light', 'dark'] as $theme) {
                yield \sprintf('RG-68 — boîte %s, thème %s', $boite, $theme) => [$boite, $theme];
            }
        }
    }

    #[TestDox('RG-68 — Page derrière la boîte ouverte : toujours visible (voile partiellement transparent) ; boutons actifs de la boîte : 4,5 pour 1 sans estompage')]
    public function testRG68PageDerriereLeVoile(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();

        $voile = $this->script('return getComputedStyle(document.querySelector("dialog[data-controller=boite][open]"), "::backdrop").backgroundColor');
        self::assertIsString($voile);
        preg_match_all('/[\d.]+/', $voile, $canaux);
        self::assertLessThan(0.8, (float) ($canaux[0][3] ?? 1), 'Le voile laisse voir la page.');
        self::assertSame([], $this->contrastesInsuffisants(['dialog[data-controller=boite][open] [data-boite-action]', 'dialog[data-controller=boite][open] #annuler']));
    }

    #[TestDox('RG-66 — Contour de sélection du champ du ratio non rogné par le défilement de la boîte (C8)')]
    public function testRG66ContourDuChampNonRogne(): void
    {
        $b = $this->preparerBoite('ratio');
        $this->ouvrir($b);

        $rogne = $this->script(<<<'JS'
            const champ = document.querySelector('dialog[data-controller=boite][open] input[type=text]');
            champ.focus();
            const style = getComputedStyle(champ);
            const marge = parseFloat(style.outlineWidth) + parseFloat(style.outlineOffset);
            const c = champ.getBoundingClientRect();
            const zone = document.querySelector('dialog[data-controller=boite][open] .boite-contenu').getBoundingClientRect();
            return c.left - marge < zone.left || c.bottom + marge > zone.bottom || c.top - marge < zone.top || c.right + marge > zone.right;
            JS);

        self::assertFalse($rogne);
    }

    #[TestDox('RG-68 — Au survol de la souris, dans les deux thèmes : menu, boutons de la liste et du tableau, boutons de chaque boîte (principal, rouge, ordinaire) et lien d\'un instrument gardent 4,5 pour 1 (C4, C14)')]
    #[DataProvider('themes')]
    public function testRG68ContrastesAuSurvol(string $theme): void
    {
        $this->controlerLesContrastesAuSurvol($theme, null);
    }

    #[TestDox('RG-68 — Au survol, avec un thème choisi opposé au réglage de l\'appareil (RG-91) : mêmes contrastes, champ « Thème » compris')]
    #[DataProvider('themesChoisis')]
    public function testRG68ContrastesAuSurvolThemeChoisi(string $appareil, string $choix): void
    {
        $this->controlerLesContrastesAuSurvol($appareil, $choix);
    }

    private function controlerLesContrastesAuSurvol(string $theme, ?string $choix): void
    {
        $this->portefeuille();
        $this->theme($theme);
        if (null !== $choix) {
            $this->retenirLeChoix($choix);
        }

        $this->navigateur->request('GET', '/');
        $insuffisants = $this->contrastesInsuffisantsAuSurvol([
            '#menu-lateral nav a[aria-current="page"]', '#menu-imports', 'button.importer', '#formulaire-actualisation button', 'td.instrument a', '.theme select',
        ]);
        $this->navigateur->request('GET', '/imports');
        $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisantsAuSurvol(['button.supprimer'])];

        foreach (['import', 'suppression', 'ratio'] as $boite) {
            $b = $this->preparerBoite($boite);
            $this->navigateur->request('GET', $b['page']);
            $this->cliquerOuvreur($b['ouvreur']);
            $this->attendreBoiteOuverte();
            $insuffisants = [...$insuffisants, ...$this->contrastesInsuffisantsAuSurvol(['dialog[data-controller=boite][open] [data-boite-action]', 'dialog[data-controller=boite][open] #annuler'])];
            $this->echap();
            $this->attendreBoiteFermee();
        }

        self::assertSame([], $insuffisants, 'Contrastes au survol inférieurs à 4,5 pour 1 (thème '.$theme.').');
    }

    #[TestDox('RG-67 — Tableau « Imports » à 360 px, nom de fichier de 255 caractères : la cellule est coupée sur plusieurs lignes et reste dans la largeur de l\'écran (C15)')]
    public function testRG67NomDeFichierDansLeTableauDesImports(): void
    {
        $this->enregistrerImport(str_repeat('f', 255));
        $this->ecran(360);
        $this->navigateur->request('GET', '/imports');

        $cellule = $this->script('const c = document.querySelector("td.fichier"); const r = c.getBoundingClientRect(); return {largeur: Math.round(r.width), lignes: Math.round((r.height - 2 * parseFloat(getComputedStyle(c).paddingTop)) / parseFloat(getComputedStyle(c).lineHeight))};');

        self::assertIsArray($cellule);
        self::assertGreaterThan(3, $cellule['lignes'], 'Le nom est coupé sur plusieurs lignes.');
        self::assertLessThanOrEqual(360, $cellule['largeur'], 'La cellule ne dépasse pas l\'écran.');
        self::assertFalse($this->pageDefile());
    }

    /**
     * Lignes de la liste : gain, perte, cours plus ancien, soldée, nom de 255 caractères ; un import au nom de fichier de 255 caractères.
     */
    private function portefeuille(): Ligne
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, str_repeat('f', 255), new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        $lvmh = F::ligne(str_repeat('N', 255), 'FR0000121014', '700', '2026-12-01');
        $air = F::ligne('Air Liquide SA', 'FR0000120073', '150', '2026-11-28');
        $perte = F::ligne('TotalEnergies SE', 'FR0000120271', '40', '2026-12-01');
        $sanofi = F::ligne('Sanofi', 'FR0000120578');
        $operations = [
            F::achat($lvmh, '2026-06-01', '2', '-1300', $import),
            F::achat($air, '2023-01-10', '7', '-1000', $import),
            F::dividende($air, '2024-05-10', '30', $import),
            F::achat($perte, '2024-01-10', '20', '-1100', $import),
            F::transfert($sanofi, '2021-01-05', '30', '-2400.00', $import),
            F::vente($sanofi, '2024-03-01', '30', '2696.50', $import),
        ];
        foreach ([$lvmh, $air, $perte, $sanofi, ...$operations] as $entite) {
            $em->persist($entite);
        }
        $em->flush();

        return $lvmh;
    }

    private function ecran(int $largeur, int $hauteur = 800): void
    {
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => $largeur, 'height' => $hauteur, 'deviceScaleFactor' => 1, 'mobile' => false]);
    }

    private function pageDefile(): bool
    {
        return true === $this->script('return document.documentElement.scrollWidth > document.documentElement.clientWidth');
    }

    private function nombreDeLignesDuNom(): int
    {
        $lignes = $this->script('const a = document.querySelector("#lignes td.instrument a"); return Math.round(a.getBoundingClientRect().height / parseFloat(getComputedStyle(a).lineHeight));');

        return is_numeric($lignes) ? (int) $lignes : 0;
    }

    /**
     * @return array{fond: float, texte: float}
     */
    private function luminances(): array
    {
        $resultat = $this->script(<<<'JS'
            const luminance = (css) => {
                const [r, g, b] = css.match(/[\d.]+/g).slice(0, 3).map((v) => {
                    const c = Number(v) / 255;
                    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
                });
                return 0.2126 * r + 0.7152 * g + 0.0722 * b;
            };
            const style = getComputedStyle(document.body);
            return {fond: luminance(style.backgroundColor), texte: luminance(style.color)};
            JS);
        self::assertIsArray($resultat);

        self::assertIsNumeric($resultat['fond']);
        self::assertIsNumeric($resultat['texte']);

        return ['fond' => (float) $resultat['fond'], 'texte' => (float) $resultat['texte']];
    }
}
