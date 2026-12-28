<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Controller\LigneController;
use App\Entity\EffetTitres;
use App\Entity\Import;
use App\Entity\Ligne;
use App\Enum\TypeOperation;
use App\Portefeuille\Portefeuille;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use Doctrine\Bundle\DoctrineBundle\DataCollector\DoctrineDataCollector;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Profiler\Profile;

/**
 * Un ancien titre et le nouveau ne font qu'une ligne (RG-228) ; les rattachements sont posés directement en base, données fictives.
 */
final class UneSeuleLigneTest extends TestFonctionnel
{
    private const string ALPHA = 'FR0000000001';
    private const string ALPHA_NV = 'NL0000000002';
    private const string ALPHA_SE = 'DE0000000003';
    private const string REPERE = 'debut_de_la_page';

    private Import $import;

    protected function setUp(): void
    {
        parent::setUp();
        $this->import = self::nouvelImport();
    }

    #[TestDox('RG-228 — Totaux, gain et période depuis l\'achat de l\'ancien titre ; chiffres clés du portefeuille inchangés (scénario « Totaux et durée de la ligne »)')]
    public function testRG228TotauxEtDuree(): void
    {
        [$alpha, $nv] = $this->alphaEtNv();
        $avant = self::chiffres($this->liste());

        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');
        $liste = $this->liste();
        $panneau = $this->panneau($nv);

        self::assertCount(1, $liste->filter('#lignes tr.ligne'));
        self::assertSame('Soldée', self::cellule($liste, self::ALPHA_NV, 'statut'));
        self::assertSame('6 000,00 €', self::cellule($liste, self::ALPHA_NV, 'total-investi'));
        self::assertSame($avant, self::chiffres($liste));
        self::assertSame('+1 500,00 €', $panneau->filter('#ligne-gain .valeur')->text());
        self::assertSame(['05/01/2021 → 01/03/2024'], $panneau->filter('#periodes .periode .dates')->each(static fn (Crawler $e): string => $e->text()));
        self::assertCount(2, $panneau->filter('#historique tr.element'));
    }

    #[TestDox('RG-228 / RG-81 — L\'adresse de l\'ancien titre ouvre le panneau de la ligne, paramètres de liste conservés')]
    public function testRG228AdresseDeLAncienTitre(): void
    {
        [$alpha, $nv] = $this->alphaEtNv();
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');

        $this->client->request('GET', '/ligne/'.$alpha->getId().'?q=alpha', server: ['HTTP_TURBO_FRAME' => 'panneau']);

        self::assertResponseRedirects('/ligne/'.$nv->getId().'?q=alpha');
    }

    #[TestDox('RG-228 / RG-93 — Exclure une opération de l\'ancien titre depuis le panneau de la ligne, puis depuis une page restée sur l\'ancien titre')]
    public function testRG228ExclusionDUneOperationDeLAncienTitre(): void
    {
        [$alpha, $nv] = $this->alphaEtNv();
        $page = $this->panneau($alpha);
        $formulaireAncien = $page->filter('#historique button.exclure')->first()->form();
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');

        $this->client->submit($formulaireAncien);
        self::assertResponseRedirects('/ligne/'.$alpha->getId());
        $this->client->followRedirect();
        self::assertResponseRedirects('/ligne/'.$nv->getId());
        self::assertContains(LigneController::OPERATION_EXCLUE, self::messages($this->client->followRedirect()));

        $this->client->submit($this->panneau($nv)->filter('#historique button.reintegrer')->form());
        self::assertResponseRedirects('/ligne/'.$nv->getId());
    }

    #[TestDox('RG-228 / RG-24 — Ratio d\'une division de l\'ancien titre saisi depuis la ligne')]
    public function testRG228RatioDUneDivisionDeLAncienTitre(): void
    {
        [$alpha, $nv] = $this->alphaEtNv();
        $division = F::division($alpha, '2022-03-01', null, $this->import);
        $this->enregistrer($alpha, [$division]);
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');

        $boite = $this->client->request('GET', '/ligne/'.$nv->getId().'/division/'.$division->getId());
        self::assertResponseIsSuccessful();
        $this->client->submit($boite->selectButton('Enregistrer')->form(['ratio_'.$division->getId().'[ratio]' => '2']));

        self::assertResponseRedirects('/ligne/'.$nv->getId());
    }

    #[TestDox('RG-228 / RG-05 — Import contenant l\'ancien code ISIN : opérations ajoutées à l\'ancien titre, comptées dans la ligne ; nom et symbole de la ligne inchangés')]
    public function testRG228ImportDeLAncienCode(): void
    {
        [$alpha, $nv] = $this->alphaEtNv();
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');
        $fichier = Classeur::operations([Classeur::operation('1', '02/04/2024', 'Alpha renommée', 'NEW:xpar', self::ALPHA, 'EUR', 'Acheter', 10, '10.00 EUR', -100)]);

        $this->importer($fichier);
        $liste = $this->liste();

        self::assertCount(1, $liste->filter('#lignes tr.ligne'));
        self::assertSame('10 actions', self::cellule($liste, self::ALPHA_NV, 'statut'));
        self::assertSame('Alpha NV', $liste->filter('tr.ligne .instrument a')->text());
        self::assertSame('NVA:xams', $liste->filter('tr.ligne .symbole')->text());
        self::assertSame('Alpha renommée', $this->ligne(self::ALPHA)->instrument);
    }

    #[TestDox('RG-228 / RG-04 — Réimport d\'un fichier déjà importé : opérations ignorées, rattachement inchangé')]
    public function testRG228Reimport(): void
    {
        $fichier = static fn (): string => Classeur::operations([
            Classeur::operation('1', '05/01/2021', 'Alpha', 'ALP:xpar', self::ALPHA, 'EUR', 'Acheter', 600, '10.00 EUR', -6000),
            Classeur::operation('2', '01/03/2024', 'Alpha NV', 'NVA:xams', self::ALPHA_NV, 'EUR', 'Acheter', 1, '10.00 EUR', -10),
        ]);
        $this->importer($fichier());
        $this->rattacher($this->ligne(self::ALPHA), $this->ligne(self::ALPHA_NV), '2023-06-12', '600', '300');

        $resultat = $this->importer($fichier());
        $liste = $this->liste();

        self::assertContains('0 opération(s) importée(s), 2 déjà présente(s) ignorée(s).', self::messages($resultat));
        self::assertCount(1, $liste->filter('#lignes tr.ligne'));
        self::assertSame('301 actions', self::cellule($liste, self::ALPHA_NV, 'statut'));
    }

    #[TestDox('RG-228 / RG-97 / RG-219 / RG-74 — Exclusions et événements en attente de l\'ancien titre comptés dans la ligne, seule comptée')]
    public function testRG228MentionsEtNombreDeLignes(): void
    {
        [$alpha, $nv] = $this->alphaEtNv();
        $exclue = F::exclue(F::dividende($alpha, '2022-01-02', '10', $this->import));
        $evenement = F::operation($alpha, TypeOperation::PlaceBoursiere, '2022-02-02', null, null, $this->import);
        $this->enregistrer($alpha, [$exclue, $evenement]);
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');

        $liste = $this->liste();

        self::assertSame('1 opération exclue', $liste->filter('#lignes .operations-exclues')->text());
        self::assertSame('1 événement de titres non pris en compte', $liste->filter('#lignes .evenements-titres')->text());
        self::assertSame('1 ligne sur 1', $liste->filter('#liste-lignes')->attr('data-liste-compte-un-value'));
        self::assertStringContainsString('Événement(s) de titres non pris en compte : 1.', $this->panneau($nv)->filter('#avertissement-titres')->text());
    }

    #[TestDox('RG-73 — Le texte cherché d\'une ligne contient le nom et le code ISIN de son ancien titre')]
    public function testRG73RechercheDeLAncienTitre(): void
    {
        [$alpha, $nv] = $this->alphaEtNv();
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');

        $texte = $this->liste()->filter('#lignes tr.ligne')->attr('data-recherche') ?? '';

        self::assertStringContainsString('alpha '.strtolower(self::ALPHA), $texte);
        self::assertStringContainsString('alpha nv '.strtolower(self::ALPHA_NV), $texte);
        self::assertCount(1, $this->client->request('GET', '/?q='.self::ALPHA)->filter('#lignes tr.ligne:not([hidden])'));
    }

    #[TestDox('RG-73 — Mots venant de titres différents (« alpha beta », Alpha rattachée à Beta) : la ligne est trouvée')]
    public function testRG73MotsDeTitresDifferents(): void
    {
        $alpha = F::ligne('Alpha', self::ALPHA);
        $beta = F::ligne('Beta', self::ALPHA_NV);
        $this->enregistrer($alpha, [F::achat($alpha, '2021-01-05', '10', '-100', $this->import)]);
        $this->enregistrer($beta, [F::achat($beta, '2024-03-01', '1', '-10', $this->import)]);
        $this->rattacher($alpha, $beta, '2023-06-12', '10', '10');

        $page = $this->client->request('GET', '/?q=alpha+beta');

        self::assertResponseIsSuccessful();
        self::assertSame(['Beta'], $page->filter('#lignes tr.ligne:not([hidden]) .instrument a')->each(static fn (Crawler $e): string => $e->text()));
    }

    #[TestDox('RG-228 / RG-223 — Effet d\'un événement lu en base : une seule ligne, quantité remplacée, événement plus en attente')]
    public function testRG228EffetDUnEvenementLuEnBase(): void
    {
        [$alpha, $nv] = $this->alphaEtNv(vendue: false);
        $fusion = F::operation($alpha, TypeOperation::Fusion, '2023-06-12', null, null, $this->import);
        $this->enregistrer($alpha, [$fusion]);
        $em = $this->entityManager();
        $em->persist(EffetTitres::deLEvenement($fusion, $this->ligne($nv->isin), F::nombre('600'), F::nombre('300')));
        $em->flush();
        $em->clear();

        $liste = $this->liste();

        self::assertCount(1, $liste->filter('#lignes tr.ligne'));
        self::assertSame('300 actions', self::cellule($liste, self::ALPHA_NV, 'statut'));
        self::assertCount(0, $liste->filter('#lignes .evenements-titres'));
        $panneau = $this->panneau($nv);
        self::assertSame('300', $panneau->filter('#resume .quantite')->text());
        self::assertCount(0, $panneau->filter('#avertissement-titres'));
    }

    #[TestDox('RG-228 / RG-132 — Le panneau d\'un import garde le nom et le code ISIN de l\'ancien titre')]
    public function testRG228PanneauDUnImport(): void
    {
        [$alpha, $nv] = $this->alphaEtNv();
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');

        $panneau = $this->client->request('GET', '/imports/'.$this->dernierImport()->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);

        self::assertContains('Alpha', $panneau->filter('tr.element .nom')->each(static fn (Crawler $e): string => $e->text()));
        self::assertStringContainsString(self::ALPHA, $panneau->text());
    }

    #[TestDox('RG-228 / RG-123 — Portefeuille actuel : la ligne porte son code ISIN, celui que le masquage utilise')]
    public function testRG228PortefeuilleActuel(): void
    {
        [$alpha, $nv] = $this->alphaEtNv(vendue: false);
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');

        $page = $this->client->request('GET', '/portefeuille');

        self::assertSame([self::ALPHA_NV], $page->filter('#repartition li')->each(static fn (Crawler $e): string => $e->attr('data-isin') ?? ''));
    }

    #[TestDox('RG-37 — Ligne issue d\'un rattachement puis supprimée : l\'adresse de son ancien titre supprimé affiche le message')]
    public function testRG37LigneSupprimee(): void
    {
        [$alpha, $nv] = $this->alphaEtNv();
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');
        $adresse = '/ligne/'.$alpha->getId();
        $this->supprimerImport($this->dernierImport());

        $this->client->request('GET', $adresse);

        self::assertResponseRedirects('/');
        self::assertContains(LigneController::LIGNE_SUPPRIMEE, self::messages($this->client->followRedirect()));
    }

    #[TestDox('RG-228 / RG-226 — Chaîne de trois titres : même ligne, même quantité et mêmes montants sur la liste, les trois adresses, le portefeuille actuel et les objectifs')]
    public function testRG228ChaineDeTroisTitres(): void
    {
        [$alpha, $nv] = $this->alphaEtNv(vendue: false);
        $se = F::ligne('Alpha SE', self::ALPHA_SE, '20', '2026-12-01');
        $this->enregistrer($se, [F::achat($se, '2024-05-02', '5', '-100', $this->import)]);
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '300');
        $this->rattacher($nv, $se, '2024-01-02', '300', '100');

        $liste = $this->liste();
        self::assertCount(1, $liste->filter('#lignes tr.ligne'));
        self::assertSame('105 actions', self::cellule($liste, self::ALPHA_SE, 'statut'));
        self::assertSame('6 100,00 €', self::cellule($liste, self::ALPHA_SE, 'total-investi'));
        self::assertSame('2 100,00 €', self::cellule($liste, self::ALPHA_SE, 'valeur-actuelle'));
        self::assertSame('6 100,00 €', $liste->filter('#chiffre-total-investi dd')->text());
        self::assertSame('2 100,00 €', $liste->filter('#chiffre-valeur-actuelle dd')->text());
        self::assertCount(1, $liste->filter('#frise-portefeuille'));

        foreach ([$alpha, $nv] as $ancien) {
            $this->client->request('GET', '/ligne/'.$ancien->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
            self::assertResponseRedirects('/ligne/'.$se->getId());
        }
        $panneau = $this->panneau($se);
        self::assertSame('105', $panneau->filter('#resume .quantite')->text());
        self::assertSame('Total investi : 6 100,00 €', $panneau->filter('#ligne-rendement .total-investi')->text());
        self::assertCount(2, $panneau->filter('#historique tr.element'));
        self::assertCount(1, $panneau->filter('#frise'));

        self::assertSame([self::ALPHA_SE], $this->client->request('GET', '/portefeuille')->filter('#repartition li')->each(static fn (Crawler $e): string => $e->attr('data-isin') ?? ''));
        self::assertSame([self::ALPHA_SE], $this->client->request('GET', '/objectifs')->filter('tr.objectif')->each(static fn (Crawler $e): string => $e->attr('data-isin') ?? ''));
    }

    #[TestDox('RG-228 / RG-153 — Une ligne détenue par les seules actions de son ancien titre est détenue ; l\'ancien titre n\'est pas une ligne')]
    public function testRG228LignesDetenues(): void
    {
        [$alpha, $nv] = $this->alphaEtNv(vendue: false);
        $solo = F::ligne('Beta', 'FR0000000009');
        $this->enregistrer($solo, [F::achat($solo, '2021-01-05', '1', '-10', $this->import)]);
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');
        $this->entityManager()->clear();

        $ids = array_map(static fn (Ligne $l): int => (int) $l->getId(), [$alpha, $nv, $solo]);
        $detenues = static::getContainer()->get(Portefeuille::class)->detenues([...$ids, 0]);

        self::assertSame([$ids[1] => true, $ids[2] => true, 0 => false], $detenues);
    }

    #[TestDox('RG-228 — La liste, le panneau et le portefeuille actuel ne font pas plus de requêtes avec plusieurs chaînes, longues ou courtes')]
    public function testRG228NombreDeRequetesConstant(): void
    {
        [$alpha, $nv] = $this->alphaEtNv(vendue: false);
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');
        $pages = ['/', '/ligne/'.$nv->getId(), '/portefeuille'];
        $uneChaine = array_map($this->nombreDeRequetes(...), $pages);
        foreach ($uneChaine as $nombre) {
            self::assertGreaterThan(1, $nombre);
        }

        $precedent = $nv;
        foreach (['Delta', 'Gamma', 'Omega'] as $rang => $nom) {
            $ancien = F::ligne($nom, 'FR000000001'.$rang);
            $this->enregistrer($ancien, [F::achat($ancien, '2020-01-02', '10', '-100', $this->import)]);
            $this->rattacher($ancien, $precedent, '2020-06-0'.(3 - $rang), '10', '10');
            $precedent = $ancien;
        }
        foreach (['Sigma', 'Kappa'] as $rang => $nom) {
            $ancien = F::ligne($nom, 'FR000000002'.$rang);
            $nouveau = F::ligne($nom.' NV', 'NL000000002'.$rang);
            $this->enregistrer($ancien, [F::achat($ancien, '2020-01-02', '10', '-100', $this->import)]);
            $this->enregistrer($nouveau, [F::achat($nouveau, '2020-01-02', '1', '-10', $this->import)]);
            $this->rattacher($ancien, $nouveau, '2020-06-01', '10', '10');
        }

        self::assertSame($uneChaine, array_map($this->nombreDeRequetes(...), $pages));
        self::assertCount(3, $this->liste()->filter('#lignes tr.ligne'));
    }

    /**
     * Alpha achetée 6 000,00 € le 05/01/2021 ; Alpha NV vendue 7 500,00 € le 01/03/2024, ou sinon détenue par les seules actions d'Alpha.
     *
     * @return array{Ligne, Ligne}
     */
    private function alphaEtNv(bool $vendue = true): array
    {
        $alpha = F::ligne('Alpha', self::ALPHA, symbole: 'ALP:xpar');
        $nv = F::ligne('Alpha NV', self::ALPHA_NV, '20', '2026-12-01', 'NVA:xams');
        $this->enregistrer($alpha, [F::achat($alpha, '2021-01-05', '600', '-6000', $this->import)]);
        $this->enregistrer($nv, $vendue ? [F::vente($nv, '2024-03-01', '600', '7500', $this->import)] : []);

        return [$alpha, $nv];
    }

    private function rattacher(Ligne $ancien, Ligne $cible, string $date, string $avant, string $apres): void
    {
        $em = $this->entityManager();
        $em->persist(EffetTitres::rattachement(
            $this->ligne($ancien->isin),
            $this->ligne($cible->isin),
            new \DateTimeImmutable($date),
            F::nombre($avant),
            F::nombre($apres),
        ));
        $em->flush();
    }

    private function liste(): Crawler
    {
        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function panneau(Ligne $ligne): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    /**
     * Total investi et total perçu du portefeuille.
     *
     * @return list<string>
     */
    private static function chiffres(Crawler $liste): array
    {
        return [$liste->filter('#chiffre-total-investi dd')->text(), $liste->filter('#chiffre-total-percu dd')->text()];
    }

    private function nombreDeRequetes(string $adresse): int
    {
        $this->client->enableProfiler();
        static::getContainer()->get(Connection::class)->executeQuery('SELECT 1 AS '.self::REPERE);
        $this->client->request('GET', $adresse, server: str_starts_with($adresse, '/ligne/') ? ['HTTP_TURBO_FRAME' => 'panneau'] : []);
        self::assertResponseIsSuccessful();
        $profil = $this->client->getProfile();
        self::assertInstanceOf(Profile::class, $profil);
        $collecteur = $profil->getCollector('db');
        self::assertInstanceOf(DoctrineDataCollector::class, $collecteur);

        // Seules les requêtes qui suivent le repère comptent : le collecteur contient parfois celles de la mise en place.
        $toutes = [];
        foreach ($collecteur->getQueries() as $requetes) {
            foreach (is_iterable($requetes) ? $requetes : [] as $requete) {
                $sql = \is_array($requete) ? ($requete['sql'] ?? '') : '';
                self::assertIsString($sql);
                $toutes[] = $sql;
            }
        }
        $reperes = array_keys(array_filter($toutes, static fn (string $sql): bool => str_contains($sql, self::REPERE)));

        return \count([] === $reperes ? $toutes : \array_slice($toutes, array_last($reperes) + 1));
    }
}
