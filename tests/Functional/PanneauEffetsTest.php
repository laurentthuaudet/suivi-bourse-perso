<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\EffetTitres;
use App\Enum\TypeOperation;
use App\Form\PageExpiree;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Ce que le panneau et la liste montrent des événements, des rattachements et des saisies à vérifier ; « Tout réintégrer ».
 */
final class PanneauEffetsTest extends TestEffets
{
    #[TestDox('RG-223 / RG-219 — Deux événements dont un traité : « · 1 événement de titres non pris en compte » (scénario)')]
    public function testRG223DeuxEvenementsDontUnTraite(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $this->evenement($alpha, '2025-04-01', TypeOperation::PlaceBoursiere);
        $this->cliquer($this->panneau($alpha), 'Marquer comme traité : Place boursière du 01/04/2025');

        self::assertSame(['1 événement de titres non pris en compte'], self::textes($this->liste(), '#lignes .evenements-titres'));
    }

    #[TestDox('RG-219 — Regroupement en attente : signalé, valeur actuelle calculée sans son effet (scénario) ; pluriel')]
    public function testRG219RegroupementEnAttente(): void
    {
        $alpha = F::ligne('Alpha', self::ALPHA, '5', '2026-12-01');
        $this->enregistrer($alpha, [F::achat($alpha, '2021-01-05', '1000', '-4000', $this->import)]);
        $this->evenement($alpha, '2025-03-03');

        $liste = $this->liste();
        self::assertSame(['1 événement de titres non pris en compte'], self::textes($liste, '#lignes .evenements-titres'));
        self::assertSame('5 000,00 €', self::cellule($liste, self::ALPHA, 'valeur-actuelle'));

        $this->evenement($alpha, '2025-04-01', TypeOperation::Fusion);
        self::assertSame(['2 événements de titres non pris en compte'], self::textes($this->liste(), '#lignes .evenements-titres'));
    }

    #[TestDox('RG-220 — Événement exclu : l\'avertissement et la mention disparaissent, chiffres inchangés (scénario)')]
    public function testRG220EvenementExclu(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2023-06-12', TypeOperation::Fusion);
        $avant = $this->panneau($alpha);
        self::assertSame(
            'Événement(s) de titres non pris en compte : 1. La quantité détenue, la valeur actuelle et la performance peuvent être inexactes.',
            $avant->filter('#avertissement-titres')->text(),
        );
        $chiffres = self::textes($avant, '#chiffres-ligne, #resume');

        $page = $this->cliquer($avant, 'Exclure : Fusion du 12/06/2023');

        self::assertCount(0, $page->filter('#avertissement-titres'));
        self::assertCount(0, $page->filter('#lignes .evenements-titres'));
        self::assertSame($chiffres, self::textes($page, '#chiffres-ligne, #resume'));
    }

    #[TestDox('RG-231 — Plusieurs saisies à vérifier : un message par date, par date croissante, même à plusieurs saisies par date ; une seule mention dans la liste')]
    public function testRG231Messages(): void
    {
        $alpha = $this->alpha();
        $premier = $this->evenement($alpha, '2025-03-03');
        $second = $this->evenement($alpha, '2025-03-03', TypeOperation::Change);
        $troisieme = $this->evenement($alpha, '2024-02-02', TypeOperation::Fusion);
        foreach ([$premier, $second, $troisieme] as $evenement) {
            $operation = $this->entityManager()->find($evenement::class, $evenement->getId()) ?? $evenement;
            $this->poser(EffetTitres::deLEvenement($operation, null, F::nombre('999'), F::nombre('500')));
        }

        self::assertSame(
            [
                'Quantité modifiée avant le 02/02/2024 : le nombre d\'actions saisi a été recalculé en proportion. Vérifiez-le.',
                'Quantité modifiée avant le 03/03/2025 : le nombre d\'actions saisi a été recalculé en proportion. Vérifiez-le.',
            ],
            self::textes($this->panneau($alpha), 'p.saisie-a-verifier'),
        );
        self::assertSame(['nombre d\'actions à vérifier'], self::textes($this->liste(), '#lignes .saisie-a-verifier'));
    }

    #[TestDox('RG-231 — Achat ancien importé après la saisie : 150 actions et « · nombre d\'actions à vérifier » (scénario)')]
    public function testRG231AchatAncienImporte(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Regroupement d\'actions du 03/03/2025'), ['nombre' => '100']);

        $this->importer(Classeur::operations([Classeur::operation('1', '02/01/2020', 'Alpha', 'FIC:xpar', self::ALPHA, 'EUR', 'Acheter', 500, '10.00 EUR', -5000)]));
        $liste = $this->liste();

        self::assertSame('150 actions', self::cellule($liste, self::ALPHA, 'statut'));
        self::assertSame(['nombre d\'actions à vérifier'], self::textes($liste, '#lignes .saisie-a-verifier'));
    }

    #[TestDox('RG-230 — Ligne issue d\'une fusion : section « Anciens titres » après les périodes, mention « Ancien titre » (scénario)')]
    public function testRG230LigneIssueDUneFusion(): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV);
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');

        $panneau = $this->panneau($nv);

        self::assertSame(['Alpha · FR0000000001 : 600 actions remplacées par 600 le 12/06/2023'], self::textes($panneau, '#anciens-titres .texte'));
        self::assertSame(['periodes', 'anciens-titres', 'flux-retenus'], array_values(array_intersect($panneau->filter('section')->each(static fn (Crawler $s): string => $s->attr('id') ?? ''), ['periodes', 'anciens-titres', 'flux-retenus'])));
        self::assertSame(['Ancien titre : Alpha · FR0000000001'], self::textes($panneau, '#historique .ancien'));
        self::assertSame(
            ['Modifier : Alpha, remplacé le 12/06/2023', 'Annuler le rattachement : Alpha, remplacé le 12/06/2023'],
            $panneau->filter('#anciens-titres button')->each(static fn (Crawler $b): string => $b->attr('aria-label') ?? ''),
        );
    }

    #[TestDox('RG-230 / RG-236 — Rattachements de même date : par nom de l\'ancien titre, puis par code ISIN ; les plus anciens d\'abord')]
    public function testRG230Ordre(): void
    {
        $nv = $this->creer('Alpha NV', self::NV, '1');
        $zeta = $this->creer('Zeta', self::ALPHA, '1');
        $betaB = $this->creer('Beta', self::BETA, '1');
        $betaA = $this->creer('Beta', self::GAMMA, '1');
        $omega = $this->creer('Omega', 'FR0000000077', '1');
        foreach ([[$zeta, '2023-06-12'], [$betaB, '2023-06-12'], [$betaA, '2023-06-12'], [$omega, '2022-06-12']] as [$ancien, $date]) {
            $this->rattacher($ancien, $nv, $date, '1', '1');
        }

        $panneau = $this->panneau($nv);

        self::assertSame(
            ['Omega · FR0000000077', 'Beta · '.self::GAMMA, 'Beta · '.self::BETA, 'Zeta · '.self::ALPHA],
            array_map(static fn (string $t): string => explode(' : ', $t)[0], self::textes($panneau, '#anciens-titres .texte')),
        );
        self::assertSame('Valeur de la ligne non tracée : Omega a été remplacé par un autre titre le 12/06/2022.', $panneau->filter('#frise-valeur-ligne-absente')->text());
    }

    #[TestDox('RG-230 — Opérations de même date et de même type : celles de l\'ancien titre avant celles du nouveau')]
    public function testRG230OperationsDeMemeDate(): void
    {
        $nv = $this->creer('Alpha NV', self::NV, '1', '2021-01-05', '-222');
        $alpha = $this->creer('Alpha', self::ALPHA, '1', '2021-01-05', '-111', self::nouvelImport());
        $this->rattacher($alpha, $nv, '2023-06-12', '1', '1');

        $panneau = $this->panneau($nv);

        self::assertSame(['-111,00 €', '-222,00 €'], \array_slice(self::textes($panneau, '#flux td.montant'), 0, 2));
        self::assertSame(['-111,00 €', '-222,00 €'], self::textes($panneau, '#historique td.montant'));
    }

    #[TestDox('RG-242 — Regroupement dont l\'effet est saisi : « (1 000 → 142 actions) » dans les opérations, les flux et la frise (scénario) ; « (traité) » ; rien dans le panneau d\'un import')]
    public function testRG242Complement(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03', montant: '4.20');
        $this->evenement($alpha, '2025-04-01', TypeOperation::PlaceBoursiere);
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Regroupement d\'actions du 03/03/2025'), ['nombre' => '142']);
        $page = $this->cliquer($this->panneau($alpha), 'Marquer comme traité : Place boursière du 01/04/2025');

        $regroupement = 'Regroupement d\'actions (1 000 → 142 actions)';
        self::assertContains($regroupement, self::textes($page, '#historique .libelle'));
        self::assertContains('Place boursière (traité)', self::textes($page, '#historique .libelle'));
        self::assertContains($regroupement, self::textes($page, '#flux td.libelle'));
        $frise = $page->filter('#frise [data-controller="frise"]')->attr('data-frise-donnees-value') ?? '';
        $portefeuille = $this->liste()->filter('#frise-portefeuille [data-controller="frise"]')->attr('data-frise-donnees-value') ?? '';
        $infobulles = static function (string $json): array {
            $donnees = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);

            self::assertIsArray($donnees);
            self::assertIsArray($donnees['operations'] ?? null);
            $textes = [];
            foreach ($donnees['operations'] as $point) {
                self::assertIsArray($point);
                self::assertIsArray($point['l'] ?? null);
                $textes = [...$textes, ...array_values($point['l'])];
            }

            return $textes;
        };
        self::assertContains($regroupement.' : 4,20 €', $infobulles($frise));
        self::assertContains('Place boursière (traité)', $infobulles($frise));
        self::assertContains($regroupement.' · Alpha : 4,20 €', $infobulles($portefeuille));
        self::assertContains('Place boursière (traité) · Alpha', $infobulles($portefeuille));

        $import = $this->client->request('GET', '/imports/'.$this->import->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        $libelles = self::textes($import, 'td.type');
        self::assertContains('Regroupement d\'actions', $libelles);
        self::assertContains('Place boursière', $libelles);
        self::assertStringNotContainsString('(', implode(' ', $libelles));
    }

    #[TestDox('RG-230 / RG-231 / RG-242 — Nombre recalculé : les textes affichent la quantité d\'avant et le nombre à jour')]
    public function testRG242NombreRecalcule(): void
    {
        $alpha = $this->alpha();
        $nv = $this->creer('Alpha NV', self::NV, '1', '2024-01-02');
        $this->evenement($alpha, '2023-06-12', TypeOperation::Fusion);
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Fusion du 12/06/2023'), ['nombre' => '100', 'titre' => (string) $nv->getId()]);
        $this->ajouter($alpha, F::achat($this->ligne(self::ALPHA), '2020-01-02', '500', '-500', self::nouvelImport()));

        $panneau = $this->panneau($nv);

        self::assertSame(['Alpha · FR0000000001 : 1 500 actions remplacées par 150 le 12/06/2023'], self::textes($panneau, '#anciens-titres .texte'));
        self::assertContains('Fusion (1 500 → 150 actions, remplacé par Alpha NV)', self::textes($panneau, '#historique .libelle'));
    }

    #[TestDox('RG-242 — Chaîne A vers B, puis B vers C : l\'événement de A dit « remplacé par B », celui de B « remplacé par C »')]
    public function testRG242Chaine(): void
    {
        $a = $this->alpha('100');
        $b = $this->creer('Beta', self::BETA, '10', '2021-01-05');
        $c = $this->creer('Gamma', self::GAMMA, '1');
        $this->evenement($a, '2022-01-03', TypeOperation::Fusion);
        $this->evenement($b, '2023-01-03', TypeOperation::Change);
        $this->valider($this->boite($a, 'Saisir l\'effet : Fusion du 03/01/2022'), ['nombre' => '50', 'titre' => (string) $b->getId()]);
        $this->valider($this->boite($b, 'Saisir l\'effet : Change du 03/01/2023'), ['nombre' => '6', 'titre' => (string) $c->getId()]);

        $libelles = self::textes($this->panneau($c), '#historique .libelle');

        self::assertContains('Fusion (100 → 50 actions, remplacé par Beta)', $libelles);
        self::assertContains('Change (60 → 6 actions, remplacé par Gamma)', $libelles);
    }

    /**
     * @return iterable<string, array{string, string, string, string}> avant, après, ancien titre, complément
     */
    public static function accords(): iterable
    {
        yield 'RG-242 — « 10 → 1 action »' => ['10', '1', '10 actions remplacées par 1', '(10 → 1 action, remplacé par Alpha NV)'];
        yield 'RG-230 — « 1 action remplacée par 3 »' => ['1', '3', '1 action remplacée par 3', '(1 → 3 actions, remplacé par Alpha NV)'];
        yield 'RG-230 — en dessous de 2 avec décimales' => ['1.5', '1.5', '1,5 action remplacée par 1,5', '(1,5 → 1,5 action, remplacé par Alpha NV)'];
        yield 'RG-230 — 2 exactement : pluriel' => ['2', '2', '2 actions remplacées par 2', '(2 → 2 actions, remplacé par Alpha NV)'];
    }

    #[DataProvider('accords')]
    #[TestDox('RG-230 / RG-242 — « action » au singulier en dessous de 2')]
    public function testRG230Accord(string $avant, string $apres, string $ancien, string $complement): void
    {
        $alpha = $this->alpha($avant);
        $nv = $this->creer('Alpha NV', self::NV, '5', '2024-01-02');
        $this->evenement($alpha, '2023-06-12', TypeOperation::Fusion);
        $this->valider($this->boite($alpha, 'Saisir l\'effet : Fusion du 12/06/2023'), ['nombre' => $apres, 'titre' => (string) $nv->getId()]);

        $panneau = $this->panneau($nv);

        self::assertSame(['Alpha · FR0000000001 : '.$ancien.' le 12/06/2023'], self::textes($panneau, '#anciens-titres .texte'));
        self::assertContains('Fusion '.$complement, self::textes($panneau, '#historique .libelle'));
    }

    #[TestDox('RG-235 — Ligne écartée faute de quantités justes : « Tout réintégrer » réintègre les 7 opérations (scénario) ; second clic : 0')]
    public function testRG235ToutReintegrer(): void
    {
        $alpha = $this->alpha();
        $this->evenement($alpha, '2025-03-03');
        foreach (range(1, 5) as $mois) {
            $this->ajouter($alpha, F::dividende($this->ligne(self::ALPHA), \sprintf('2022-0%d-02', $mois), '10', self::nouvelImport()));
        }
        $this->entityManager()->getConnection()->executeStatement('UPDATE operation SET exclue_du_calcul = true');
        $this->entityManager()->clear();
        $panneau = $this->panneau($alpha);
        $form = $this->bouton($panneau, 'Tout réintégrer')->form();

        $this->client->submit($form);
        $page = $this->suivre();

        self::assertContains('Opérations réintégrées dans le calcul : 7.', self::messages($page));
        self::assertCount(0, $page->filter('#historique .mention-exclue'));
        self::assertCount(0, $page->filter('button.tout-reintegrer'));

        $this->client->submit($form);
        self::assertContains('Opérations réintégrées dans le calcul : 0.', self::messages($this->suivre()));
    }

    #[TestDox('RG-235 — Bouton à partir de deux opérations exclues, anciens titres compris ; page expirée : rien n\'est réintégré')]
    public function testRG235AnciensTitresEtPageExpiree(): void
    {
        $alpha = $this->alpha('600');
        $nv = $this->creer('Alpha NV', self::NV, '1', '2024-01-02');
        $this->rattacher($alpha, $nv, '2023-06-12', '600', '600');
        $panneau = $this->cliquer($this->panneau($nv), 'Exclure : Achat du 05/01/2021');
        self::assertCount(0, $panneau->filter('button.tout-reintegrer'));
        $panneau = $this->cliquer($panneau, 'Exclure : Achat du 02/01/2024');

        $form = $this->bouton($panneau, 'Tout réintégrer')->form();
        $this->expirerLaPage();
        $this->client->submit($form);
        self::assertContains(PageExpiree::MESSAGE, self::messages($this->suivre()));
        $this->client->setServerParameter('HTTP_SEC_FETCH_SITE', 'same-origin');

        $page = $this->cliquer($this->panneau($nv), 'Tout réintégrer');

        self::assertContains('Opérations réintégrées dans le calcul : 2.', self::messages($page));
    }

    #[TestDox('RG-227 — Sans autre ligne : pas de bouton « Rattacher à un autre titre »')]
    public function testRG227SansAutreLigne(): void
    {
        $alpha = $this->alpha();

        self::assertCount(0, $this->panneau($alpha)->filter('button.rattacher'));
    }
}
