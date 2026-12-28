<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Enum\TypeImport;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Message des lignes à corriger dans un vrai Chrome : panneau ouvert depuis un nom (RG-248), 5 lignes puis les autres (RG-250),
 * dépliage gardé tant qu'on reste sur la liste (RG-251). Données fictives : « Action 01 », « Action 02 »….
 */
final class LignesACorrigerTest extends NavigateurTestCase
{
    private const string MESSAGE = '#lignes-a-corriger';
    private const string BOUTON = '#lignes-a-corriger button';

    protected function tearDown(): void
    {
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => false]);
        parent::tearDown();
    }

    #[TestDox('RG-248 — Clic sur un nom du message : panneau par-dessus la liste ; à la fermeture, la sélection revient sur ce nom dans le message (scénario)')]
    #[DataProvider('fermetures')]
    public function testRG248OuvertureEtFermeture(string $moyen): void
    {
        $ids = $this->lignes(2);
        $this->ouvrirLaListe('/?q=action&tri=gain.desc');

        $this->cliquer($this->nomDuMessage($ids[2]));
        $this->attendrePanneau('Action 02');
        self::assertSame('/ligne/'.$ids[2].'?q=action&tri=gain.desc', $this->adresse());

        match ($moyen) {
            'fermer' => $this->cliquer('#fermer-panneau'),
            'echap' => $this->echap(),
            default => $this->pilote()->navigate()->back(),
        };
        $this->attendrePanneauFerme();

        $this->attendreSelection('message:'.$ids[2]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function fermetures(): iterable
    {
        yield 'bouton « Fermer »' => ['fermer'];
        yield 'touche Échap' => ['echap'];
        yield 'page précédente' => ['precedent'];
    }

    #[TestDox('RG-248 — Au clavier : touche Entrée sur un nom du message, puis le même nom est resélectionné')]
    public function testRG248Clavier(): void
    {
        $ids = $this->lignes(2);
        $this->ouvrirLaListe('/');
        $this->pilote()->findElement(WebDriverBy::cssSelector($this->nomDuMessage($ids[1])))->sendKeys(WebDriverKeys::ENTER);
        $this->attendrePanneau('Action 01');

        $this->echap();
        $this->attendrePanneauFerme();

        $this->attendreSelection('message:'.$ids[1]);
    }

    #[TestDox('RG-248 / RG-79 — Ouvert depuis le tableau : la sélection revient sur le nom dans le tableau, même si la ligne est dans le message')]
    public function testRG248OuvertDepuisLeTableau(): void
    {
        $ids = $this->lignes(2);
        $this->ouvrirLaListe('/');

        $this->cliquer($this->nomDuTableau($ids[1]));
        $this->attendrePanneau('Action 01');
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        $this->attendreSelection('tableau:'.$ids[1]);
    }

    #[TestDox('RG-248 — Ligne corrigée dans le panneau : elle quitte le message ; à la fermeture, la sélection est sur son nom dans le tableau')]
    public function testRG248LigneCorrigee(): void
    {
        $ids = $this->lignes(2);
        $this->ouvrirLaListe('/');
        $this->cliquer($this->nomDuMessage($ids[1]));
        $this->attendrePanneau('Action 01');

        $this->renseignerLeRatio();
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        $this->attendreSelection('tableau:'.$ids[1]);
        self::assertSame(['Action 02 : division à renseigner'], $this->entrees());
    }

    #[TestDox('RG-248 / RG-76 — Ligne corrigée et masquée dans le tableau par la recherche : la sélection passe sur le champ de recherche')]
    public function testRG248LigneMasqueeParLaRecherche(): void
    {
        $ids = $this->lignes(2);
        $this->ouvrirLaListe('/?q=Action+02');
        $this->cliquer($this->nomDuMessage($ids[1]));
        $this->attendrePanneau('Action 01');
        $this->assertListeFiltree($ids[2]);

        $this->renseignerLeRatio();
        $this->assertListeFiltree($ids[2]);
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        $this->attendreSelection('recherche-texte');
        $this->assertListeFiltree($ids[2]);
        self::assertSame('/?q=Action+02', $this->adresse());
    }

    #[TestDox('RG-248 / RG-226 — Ligne rattachée à une autre dans le panneau ouvert depuis le message : à la fermeture, la sélection est sur le champ de recherche')]
    public function testRG248LigneRattachee(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'rattachement.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        // « Alpha », sans cours connu, est dans le message ; « Alpha NV », à jour, n'y est pas.
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $nv = F::ligne('Alpha NV', 'NL0000000002', '12', '2026-12-01');
        foreach ([$import, $alpha, $nv, F::achat($alpha, '2021-01-05', '1000', '-4000', $import), F::achat($nv, '2024-01-02', '10', '-100', $import)] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        $this->ouvrirLaListe('/');
        $this->cliquer($this->nomDuMessage((int) $alpha->getId()));
        $this->attendrePanneau('Alpha');

        $this->cliquerOuvreur('dialog.panneau button.rattacher');
        $this->attendreBoiteOuverte();
        $this->script(\sprintf('document.getElementById("effet_titre").value = "%d"; document.getElementById("effet_date").value = "2023-06-12"', (int) $nv->getId()));
        $this->saisirLeRatio('1000');
        $this->agir();
        $this->attendrePanneau('Alpha NV');
        $this->attendreBoiteFermee();
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        $this->attendreSelection('recherche-texte');
    }

    #[TestDox('RG-248 / RG-250 / RG-251 — Message replié, ligne ouverte parmi les 5 premières puis devenue soldée, sixième : le message se déplie, son nom est sélectionné et il reste déplié')]
    public function testRG248LignePasseeAuDelaDeLaCinquieme(): void
    {
        $ids = $this->lignes(5);
        // « Action 00 » : 10 achetées, 5 vendues après la division. Détenue (5) avant le ratio, soldée (-3) avec le ratio 0,2.
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'soldee.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $ligne = F::ligne('Action 00', 'FR0000000100', '12', '2026-12-01');
        foreach ([$import, $ligne, F::achat($ligne, '2023-01-10', '10', '-500', $import), F::division($ligne, '2024-06-10', null, $import), F::vente($ligne, '2025-01-10', '5', '300', $import)] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
        $id = (int) $ligne->getId();
        $this->ouvrirLaListe('/');
        self::assertSame(5, $this->lignesAffichees());
        self::assertStringStartsWith('Action 00 :', $this->entrees()[0]);
        $this->cliquer($this->nomDuMessage($id));
        $this->attendrePanneau('Action 00');

        $this->renseignerLeRatio('0,2');
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        $this->attendreSelection('message:'.$id);
        self::assertSame('Action 00 : plus d\'actions vendues que détenues', $this->entrees()[5]);
        self::assertSame(\count($ids) + 1, $this->lignesAffichees());
        self::assertFalse($this->boutonAffiche());
        $this->navigateur->request('GET', '/');
        $this->attendrePanneauPret();
        $this->assertDeplie(6, 'Après un rechargement.');
    }

    #[TestDox('RG-250 — 6 lignes : 5 affichées ; un clic montre la sixième, le bouton disparaît et la sélection passe sur son nom (scénario)')]
    public function testRG250SixLignes(): void
    {
        $ids = $this->lignes(6);
        $this->ouvrirLaListe('/');
        self::assertSame(5, $this->lignesAffichees());
        self::assertSame('Afficher l\'autre ligne', $this->pilote()->findElement(WebDriverBy::cssSelector(self::BOUTON))->getText());
        $this->script('window.sansRechargement = true');

        $this->cliquer(self::BOUTON);

        self::assertSame(6, $this->lignesAffichees());
        self::assertFalse($this->boutonAffiche());
        $this->attendreSelection('message:'.$ids[6]);
        self::assertTrue($this->script('return window.sansRechargement === true'));
    }

    #[TestDox('RG-250 — 12 lignes : « Afficher les 7 autres lignes », au clavier, la sélection passe sur le sixième nom')]
    public function testRG250AuClavier(): void
    {
        $ids = $this->lignes(12);
        $this->ouvrirLaListe('/');
        $bouton = $this->pilote()->findElement(WebDriverBy::cssSelector(self::BOUTON));
        self::assertSame('Afficher les 7 autres lignes', $bouton->getText());

        $bouton->sendKeys(WebDriverKeys::ENTER);

        self::assertSame(12, $this->lignesAffichees());
        $this->attendreSelection('message:'.$ids[6]);
    }

    #[TestDox('RG-250 — Sans JavaScript : toutes les lignes sont affichées, sans bouton')]
    public function testRG250SansJavaScript(): void
    {
        $this->lignes(7);
        $this->cdp('Emulation.setScriptExecutionDisabled', ['value' => true]);

        $this->navigateur->request('GET', '/');

        self::assertCount(7, array_filter(
            $this->pilote()->findElements(WebDriverBy::cssSelector(self::MESSAGE.' li')),
            static fn ($li): bool => $li->isDisplayed(),
        ));
        self::assertFalse($this->pilote()->findElement(WebDriverBy::cssSelector(self::BOUTON))->isDisplayed());
    }

    #[TestDox('RG-251 — 12 lignes dépliées : la huitième est corrigée dans son panneau ; 11 lignes affichées, sans bouton (scénario)')]
    public function testRG251ResteDeplieApresUneEcriture(): void
    {
        $ids = $this->lignes(12);
        $this->ouvrirLaListe('/');
        $this->cliquer(self::BOUTON);
        $this->cliquer($this->nomDuMessage($ids[8]));
        $this->attendrePanneau('Action 08');

        $this->renseignerLeRatio();
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        self::assertSame(11, $this->lignesAffichees());
        self::assertFalse($this->boutonAffiche());
    }

    #[TestDox('RG-250 / RG-248 — Navigateur qui refuse de retenir quoi que ce soit : le bouton montre les autres lignes et un nom ouvre son panneau')]
    public function testRG250StockageRefuse(): void
    {
        $ids = $this->lignes(6);
        $this->injecterAvantChargement(<<<'JS'
            for (const methode of ['getItem', 'setItem', 'removeItem']) {
                Storage.prototype[methode] = function () { throw new DOMException('refusé', 'SecurityError'); };
            }
            JS);
        $this->ouvrirLaListe('/');

        $this->cliquer(self::BOUTON);
        self::assertSame(6, $this->lignesAffichees());
        $this->cliquer($this->nomDuMessage($ids[6]));

        $this->attendrePanneau('Action 06');
    }

    #[TestDox('RG-251 — Déplié, puis ligne corrigée jusqu\'à 5 lignes : toutes affichées, sans bouton')]
    public function testRG251CinqLignesApresCorrection(): void
    {
        $ids = $this->lignes(6);
        $this->ouvrirLaListe('/');
        $this->cliquer(self::BOUTON);
        $this->cliquer($this->nomDuMessage($ids[6]));
        $this->attendrePanneau('Action 06');

        $this->renseignerLeRatio();
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        self::assertSame(5, $this->lignesAffichees());
        self::assertFalse($this->boutonAffiche());
    }

    #[TestDox('RG-251 — Déplié : il le reste après un panneau, un tri, une recherche, un rechargement, « Actualiser les cours » et « Importer »')]
    public function testRG251ResteDeplieSurLaListe(): void
    {
        $ids = $this->lignes(7);
        $this->ouvrirLaListe('/');
        $this->cliquer(self::BOUTON);

        $this->cliquer($this->nomDuMessage($ids[7]));
        $this->attendrePanneau('Action 07');
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();
        $this->assertDeplie(7, 'Après un panneau.');

        $this->cliquer('#lignes th button, #lignes th a');
        $this->assertDeplie(7, 'Après un tri.');
        $this->pilote()->findElement(WebDriverBy::id('recherche-texte'))->sendKeys('Action 01');
        $this->assertDeplie(7, 'Après une recherche.');

        $this->navigateur->request('GET', '/');
        $this->attendrePanneauPret();
        $this->assertDeplie(7, 'Après un rechargement.');

        $this->attendreBoitePrete();
        $this->cliquerAction('#formulaire-actualisation button');
        $this->attendre(fn (): bool => str_contains($this->messagesDeLaPage(), 'cours'), 'Message de l\'actualisation.');
        $this->assertDeplie(7, 'Après « Actualiser les cours ».');

        $this->attendreBoitePrete();
        $this->cliquerOuvreur('button.importer');
        $this->attendreBoiteOuverte();
        $this->choisirFichier($this->exportEuros());
        $this->agir();
        $this->attendreMessageDeLaPage('opération(s) importée(s)');
        $this->assertDeplie(8, 'Après « Importer » : la ligne importée, sans cours connu, s\'ajoute au message.');
    }

    #[TestDox('RG-251 — Page de secours ouverte depuis le message puis « Fermer » : toujours déplié')]
    public function testRG251PageDeSecours(): void
    {
        $ids = $this->lignes(7);
        $this->ouvrirLaListe('/');
        $this->cliquer(self::BOUTON);

        $this->navigateur->request('GET', '/ligne/'.$ids[7]);
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau")?.open === true'), 'Panneau servi ouvert.');
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        $this->assertDeplie(7, 'Après la page de la ligne.');
    }

    #[TestDox('RG-251 — Retour d\'une autre page du menu, par le menu ou par « Précédent » : de nouveau 5 lignes et le bouton')]
    #[DataProvider('pagesEtRetours')]
    public function testRG251ReplieApresUneAutrePage(string $menu, string $retour): void
    {
        $this->lignes(7);
        $this->ouvrirLaListe('/');
        $this->cliquer(self::BOUTON);
        $this->ouvrirLeMenu();

        $this->cliquer($menu);
        $this->attendre(fn (): bool => true === $this->script(\sprintf('return document.querySelector("%s[aria-current=page]") !== null', $menu)), 'La page du menu est affichée.');
        if ('menu' === $retour) {
            $this->ouvrirLeMenu();
            $this->cliquer('#menu-lignes');
        } else {
            $this->pilote()->navigate()->back();
        }
        $this->attendrePanneauPret();

        $this->assertReplie();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function pagesEtRetours(): iterable
    {
        yield 'Imports, par le menu' => ['#menu-imports', 'menu'];
        yield 'Imports, par « Précédent »' => ['#menu-imports', 'precedent'];
        yield 'Portefeuille actuel, par le menu' => ['#menu-portefeuille', 'menu'];
        yield 'Objectifs de cours, par « Précédent »' => ['#menu-objectifs', 'precedent'];
    }

    #[TestDox('RG-251 — Clic sur « Lignes » depuis la liste : de nouveau 5 lignes')]
    public function testRG251ClicSurLignes(): void
    {
        $this->lignes(7);
        $this->ouvrirLaListe('/');
        $this->cliquer(self::BOUTON);
        $this->ouvrirLeMenu();

        $this->cliquer('#menu-lignes');

        $this->assertReplie();
    }

    #[TestDox('RG-251 / RG-248 — Message replié, panneau ouvert depuis le tableau : il reste replié')]
    public function testRG251ResteReplie(): void
    {
        $ids = $this->lignes(7);
        $this->ouvrirLaListe('/');

        $this->cliquer($this->nomDuTableau($ids[7]));
        $this->attendrePanneau('Action 07');
        $this->cliquer('#fermer-panneau');
        $this->attendrePanneauFerme();

        self::assertSame(5, $this->lignesAffichees());
        self::assertTrue($this->boutonAffiche());
    }

    /**
     * Lignes détenues « Action 01 », « Action 02 »…, chacune avec une division dont le ratio est à renseigner.
     *
     * @return array<int, int> identifiant de chaque ligne, par numéro
     */
    private function lignes(int $nombre): array
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'message.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        $lignes = [];
        for ($i = 1; $i <= $nombre; ++$i) {
            $ligne = F::ligne(\sprintf('Action %02d', $i), \sprintf('FR%010d', 100 + $i), '12', '2026-12-01');
            $em->persist($ligne);
            $em->persist(F::achat($ligne, '2023-01-10', '5', '-500', $import));
            $em->persist(F::division($ligne, '2024-06-10', null, $import));
            $lignes[$i] = $ligne;
        }
        $em->flush();

        return array_map(static fn ($ligne): int => (int) $ligne->getId(), $lignes);
    }

    private function ouvrirLaListe(string $adresse): void
    {
        $this->navigateur->request('GET', $adresse);
        $this->attendrePanneauPret();
    }

    private function attendrePanneauPret(): void
    {
        $this->attendre(
            fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.getElementById("liste-lignes") !== null && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null'),
            'Le panneau n\'est pas prêt : Turbo ou son contrôleur n\'est pas connecté.',
        );
    }

    private function attendrePanneau(string $instrument): void
    {
        $this->attendre(
            fn (): bool => true === $this->script(\sprintf('return document.querySelector("dialog.panneau")?.open === true && document.getElementById("panneau-titre")?.textContent.trim() === "%s"', $instrument)),
            \sprintf('Le panneau « %s » ne s\'est pas ouvert.', $instrument),
        );
    }

    private function attendrePanneauFerme(): void
    {
        $this->attendre(fn (): bool => false === $this->script('return document.querySelector("dialog.panneau")?.open === true'), 'Le panneau ne s\'est pas fermé.');
    }

    private function renseignerLeRatio(string $ratio = '2'): void
    {
        $this->cliquerOuvreur('dialog.panneau button.ratio');
        $this->attendreBoiteOuverte();
        $this->saisirLeRatio($ratio);
        $this->agir();
        $this->attendre(fn (): bool => str_contains($this->messagesDeLaPage(), 'Ratio de division enregistré.'), 'Message du ratio dans le panneau.');
    }

    private function assertListeFiltree(int $seuleAffichee): void
    {
        self::assertSame([(string) $seuleAffichee], $this->script('return [...document.querySelectorAll("#lignes tr.ligne:not([hidden]) a[data-panneau-id]")].map((a) => a.dataset.panneauId)'));
    }

    private function nomDuMessage(int $id): string
    {
        return self::MESSAGE.' a[data-panneau-id="'.$id.'"]';
    }

    private function nomDuTableau(int $id): string
    {
        return '#lignes a[data-panneau-id="'.$id.'"]';
    }

    /**
     * La sélection clavier : « message:<id> », « tableau:<id> » ou l'identifiant de l'élément.
     */
    private function attendreSelection(string $attendue): void
    {
        $selection = '';
        $this->attendre(function () use ($attendue, &$selection): bool {
            $selection = $this->script('const e = document.activeElement; if (e.dataset.panneauId) { return (e.closest("#lignes-a-corriger") ? "message:" : "tableau:") + e.dataset.panneauId; } return e.id');

            return $attendue === $selection;
        }, 'Sélection attendue : '.$attendue.'.');
        self::assertSame($attendue, $selection);
    }

    /**
     * @return list<string>
     */
    private function entrees(): array
    {
        $textes = $this->script('return [...document.querySelectorAll("#lignes-a-corriger li")].map((li) => li.textContent.trim())');
        self::assertIsArray($textes);

        return array_values(array_map(static fn (mixed $texte): string => \is_string($texte) ? $texte : '', $textes));
    }

    private function lignesAffichees(): int
    {
        $nombre = $this->script('return [...document.querySelectorAll("#lignes-a-corriger li")].filter((li) => li.getClientRects().length > 0).length');

        return \is_int($nombre) ? $nombre : 0;
    }

    private function boutonAffiche(): bool
    {
        return true === $this->script('return (document.querySelector("#lignes-a-corriger button")?.getClientRects().length ?? 0) > 0');
    }

    private function assertReplie(): void
    {
        $this->attendre(fn (): bool => 5 === $this->lignesAffichees() && $this->boutonAffiche(), 'Le message n\'est pas de nouveau replié.');
        self::assertSame(5, $this->lignesAffichees());
    }

    private function assertDeplie(int $lignes, string $moment): void
    {
        $this->attendre(fn (): bool => $lignes === $this->lignesAffichees() && !$this->boutonAffiche(), $moment.' Le message est replié.');
        self::assertSame($lignes, $this->lignesAffichees(), $moment);
    }

    private function adresse(): string
    {
        $adresse = $this->script('return location.pathname + location.search');

        return \is_string($adresse) ? $adresse : '';
    }
}
