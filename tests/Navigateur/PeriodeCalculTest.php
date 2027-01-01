<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Repository\CoursCw8Repository;
use App\Repository\CoursLigneRepository;
use App\Tests\Support\Fabrique as F;
use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * La période de calcul dans un vrai Chrome (RG-275, RG-295, RG-298) : ce que les scripts de la liste et du panneau ajoutent au rendu du
 * serveur. Données fictives, datées par rapport au jour du test.
 *
 * « Alpha » et « Beta » sont détenues ; « Sanofi », avec un événement de titres en attente, et « Soldée » ont été vendues il y a trois ans :
 * la période « 1 an » les masque.
 */
final class PeriodeCalculTest extends NavigateurTestCase
{
    protected function tearDown(): void
    {
        $this->cdp('Emulation.clearDeviceMetricsOverride', []);
        parent::tearDown();
    }

    #[TestDox('RG-298 — Tri et recherche faits par le script puis période choisie : raccourci et « Appliquer » les gardent')]
    public function testRG298TriPuisPeriode(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->trierEtChercher();

        $this->cliquer('.raccourcis a[href*="periode=1an"]');

        $this->attendreAdresse(['tri' => 'gain.desc', 'q' => 'a', 'periode' => '1an']);
        $this->controlerTriEtRecherche();

        $debut = new \DateTimeImmutable('-2 years')->format('Y-m-d');
        $fin = new \DateTimeImmutable('-1 month')->format('Y-m-d');
        $this->script(\sprintf('document.getElementById("periode-debut").value = "%s"; document.getElementById("periode-fin").value = "%s"', $debut, $fin));
        $this->cliquer('#formulaire-periode button');

        $this->attendreAdresse(['tri' => 'gain.desc', 'q' => 'a', 'debut' => $debut, 'fin' => $fin]);
        $this->controlerTriEtRecherche();
    }

    #[TestDox('RG-298 — Période puis tri et recherche : liens et formulaires modifiés par le script la gardent, « Effacer » et « Rétablir » aussi')]
    public function testRG298PeriodePuisTri(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/?periode=1an');
        $this->trierEtChercher();
        $this->attendreAdresse(['tri' => 'gain.desc', 'q' => 'a', 'periode' => '1an']);

        $cibles = $this->script(<<<'JS'
            return [...document.querySelectorAll('a[href], form')].filter((e) => e.id !== 'menu-lignes').map((e) => {
                const formulaire = e.tagName === 'FORM';
                const url = new URL(formulaire ? e.action : e.href, location.href);
                if (!/^\/($|ligne\/|import$|cours)/.test(url.pathname)) { return null; }
                // Un formulaire GET n'envoie que ses champs.
                const parametres = formulaire && e.method === 'get' ? [...new URLSearchParams(new FormData(e, e.querySelector('button[name]')))] : [...url.searchParams];
                return {
                    id: e.id,
                    genre: e.closest('.raccourcis') ? 'raccourci' : (e.id || (e.hasAttribute('data-panneau-lien') ? 'panneau' : url.pathname)),
                    parametres: Object.fromEntries(parametres),
                    suivi: e.hasAttribute('data-liste-adresse') || ['recherche', 'effacer-recherche', 'retablir-ordre'].includes(e.id),
                };
            }).filter((cible) => cible !== null);
            JS);
        self::assertIsArray($cibles);

        $vues = [];
        foreach ($cibles as $cible) {
            self::assertIsArray($cible);
            $genre = $cible['genre'];
            $parametres = $cible['parametres'];
            self::assertIsString($genre);
            self::assertIsArray($parametres);
            $vues[$genre] = true;
            $voulus = match ($genre) {
                'raccourci' => ['tri' => 'gain.desc', 'q' => 'a'],
                'effacer-recherche' => ['tri' => 'gain.desc', 'periode' => '1an'],
                'retablir-ordre' => ['q' => 'a', 'periode' => '1an'],
                'formulaire-periode' => ['tri' => 'gain.desc', 'q' => 'a'],
                // Les liens des panneaux portent la période ; tri et recherche y sont repris de l'adresse au clic.
                default => true === $cible['suivi'] ? ['tri' => 'gain.desc', 'q' => 'a', 'periode' => '1an'] : ['periode' => '1an'],
            };
            foreach ($voulus as $nom => $valeur) {
                self::assertSame($valeur, $parametres[$nom] ?? null, $genre.' : '.$nom);
            }
            if ('raccourci' === $genre || 'formulaire-periode' === $genre) {
                self::assertSame('raccourci' === $genre ? [] : ['debut', 'fin'], array_values(array_diff(array_keys($parametres), ['tri', 'q', 'periode'])), $genre);
            }
        }
        foreach (['raccourci', 'effacer-recherche', 'retablir-ordre', 'formulaire-periode', 'formulaire-actualisation', 'ouvrir-import', 'panneau', 'recherche'] as $genre) {
            self::assertArrayHasKey($genre, $vues, 'Cible balayée : '.$genre);
        }

        $this->cliquer('#effacer-recherche');
        $this->attendreAdresse(['tri' => 'gain.desc', 'periode' => '1an']);
        $this->cliquer('#retablir-ordre');
        $this->attendreAdresse(['periode' => '1an']);
    }

    #[TestDox('RG-298 / RG-77 — CL-98 : « Précédent » revient à la période d\'avant')]
    public function testRG298PagePrecedente(): void
    {
        $this->portefeuille();
        $this->navigateur->request('GET', '/');
        $this->cliquer('.raccourcis a[href*="periode=1an"]');
        $this->attendreAdresse(['periode' => '1an']);
        $this->cliquer('.raccourcis a[href*="periode=3ans"]');
        $this->attendreAdresse(['periode' => '3ans']);

        $this->pilote()->navigate()->back();

        $this->attendreAdresse(['periode' => '1an']);
        $signale = fn (): mixed => $this->script('return document.querySelector(".raccourcis a[aria-current]")?.textContent.trim()');
        $this->attendre(static fn (): bool => '1 an' === $signale(), 'Le raccourci « 1 an » est signalé.');
        self::assertSame('1 an', $signale());
    }

    #[TestDox('RG-295 / RG-248 — Fermeture du panneau d\'une ligne masquée : nom dans le message, sinon champ de recherche')]
    public function testRG295RetourDeLaSelection(): void
    {
        $ids = $this->portefeuille();

        $this->navigateur->request('GET', '/?periode=1an');
        $this->cliquer('#lignes-a-corriger a[data-panneau-id="'.$ids['Sanofi'].'"]');
        $this->attendre(fn (): bool => null !== $this->script('return document.getElementById("ligne-masquee")'), 'Panneau de la ligne masquée.');
        $this->cliquer('#fermer-panneau');
        $this->attendre(fn (): bool => true === $this->script('return document.activeElement.closest("#lignes-a-corriger") !== null'), 'La sélection revient sur le nom dans le message.');

        $this->navigateur->request('GET', '/ligne/'.$ids['Soldée'].'?periode=1an');
        $this->cliquer('#fermer-panneau');
        $this->attendre(fn (): bool => 'recherche-texte' === $this->elementActif(), 'La sélection passe sur le champ de recherche.');
        self::assertSame('recherche-texte', $this->elementActif());
    }

    #[TestDox('RG-295 / RG-291 — Toutes les lignes masquées : à la fermeture, la sélection passe sur « Début »')]
    public function testRG295RetourSurLeDebut(): void
    {
        $ids = $this->portefeuille(detenues: false);

        $this->navigateur->request('GET', '/ligne/'.$ids['Soldée'].'?periode=1an');
        $this->cliquer('#fermer-panneau');

        $this->attendre(fn (): bool => 'periode-debut' === $this->elementActif(), 'La sélection passe sur « Début ».');
        self::assertSame('periode-debut', $this->elementActif());
    }

    #[TestDox('RG-275 / RG-67 — CL-2 : 360 pixels de large, champs, bouton et raccourcis à la ligne, sans défilement horizontal de la page')]
    public function testRG275EcranEtroit(): void
    {
        $this->portefeuille();
        $this->redimensionner(360);

        foreach (['/?periode=1an', '/?debut=1900-01-01&fin=2900-01-01'] as $adresse) {
            $this->navigateur->request('GET', $adresse);
            self::assertTrue((bool) $this->script('return document.documentElement.scrollWidth <= document.documentElement.clientWidth'), $adresse);
            self::assertTrue((bool) $this->script('return [...document.querySelectorAll("#periode-calcul a, #periode-calcul input:not([type=hidden]), #periode-calcul button, #periode-calcul p")].every((e) => { const r = e.getBoundingClientRect(); return r.width > 0 && r.left >= 0 && r.right <= document.documentElement.clientWidth; })'), $adresse);
        }
    }

    private function trierEtChercher(): void
    {
        $this->cliquer('th button[data-colonne=gain]');
        $this->pilote()->findElement(WebDriverBy::id('recherche-texte'))->sendKeys('a');
        $this->attendre(fn (): bool => str_contains($this->navigateur->getCurrentURL(), 'q=a'), 'La recherche est dans l\'adresse.');
    }

    private function controlerTriEtRecherche(): void
    {
        $this->attendre(fn (): bool => 'a' === $this->script('return document.getElementById("recherche-texte")?.value'), 'Recherche conservée.');
        self::assertSame('gain', $this->script('return document.querySelector("th[aria-sort] button")?.dataset.colonne'), 'Tri conservé.');
    }

    /**
     * @param array<string, string> $parametres ceux de l'adresse, dans l'ordre
     */
    private function attendreAdresse(array $parametres): void
    {
        $attendue = '/'.([] === $parametres ? '' : '?'.http_build_query($parametres));

        $this->attendre(fn (): bool => str_ends_with($this->navigateur->getCurrentURL(), $attendue) && false === $this->script('return document.querySelector("[aria-busy=true]") !== null'), 'Adresse attendue : '.$attendue);
    }

    /**
     * @return array<string, int> identifiant de chaque ligne, par nom
     */
    private function portefeuille(bool $detenues = true): array
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'periode.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        $jour = static fn (string $avant): string => new \DateTimeImmutable($avant)->format('Y-m-d');

        $lignes = [];
        $operations = [];
        foreach (['Sanofi' => 'FR0000120578', 'Soldée' => 'FR0000000009'] as $nom => $isin) {
            $ligne = $lignes[$nom] = F::ligne($nom, $isin);
            array_push($operations, F::achat($ligne, $jour('-5 years'), '10', '-1000', $import), F::vente($ligne, $jour('-3 years -1 month'), '10', '1100', $import));
        }
        $operations[] = F::operation($lignes['Sanofi'], TypeOperation::Change, $jour('-4 years'), null, null, $import);
        if ($detenues) {
            foreach (['Alpha' => ['FR0000000001', '120'], 'Beta' => ['FR0000000002', '90']] as $nom => [$isin, $cours]) {
                $ligne = $lignes[$nom] = F::ligne($nom, $isin, $cours, $jour('-1 day'));
                $operations[] = F::achat($ligne, $jour('-5 years'), '10', '-1000', $import);
            }
        }
        array_map($em->persist(...), [...array_values($lignes), ...$operations]);
        $em->flush();

        $ids = array_map(static fn (Ligne $ligne): int => $ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.'), $lignes);
        $conteneur = static::getContainer();
        foreach (['Alpha', 'Beta'] as $nom) {
            if (isset($ids[$nom])) {
                $conteneur->get(CoursLigneRepository::class)->completer($ids[$nom], [$jour('-5 years') => F::nombre('100'), $jour('-1 year') => F::nombre('100'), $jour('-1 month') => F::nombre('105')], []);
            }
        }
        $conteneur->get(CoursCw8Repository::class)->remplacer([$jour('-5 years') => F::nombre('300'), $jour('-1 year') => F::nombre('400'), $jour('-1 day') => F::nombre('440')]);

        return $ids;
    }
}
