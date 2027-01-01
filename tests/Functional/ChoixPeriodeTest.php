<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Le choix « Période de calcul » de la liste des lignes (RG-275 à RG-279), sans JavaScript.
 */
final class ChoixPeriodeTest extends TestEcranPeriode
{
    private const string SUFFIXE = ' Les chiffres sont affichés depuis le début.';

    #[TestDox('RG-275 — Deux dates saisies ; choix absent sans ligne (CL-1), utilisable sans JavaScript (CL-3)')]
    public function testRG275ChoixDePeriode(): void
    {
        $page = $this->page('/');
        self::assertCount(0, $page->filter('#periode-calcul'));
        self::assertSame('Aucune ligne. Importez un export de votre courtier.', $page->filter('#aucune-ligne')->text());

        $ligne = $this->ligneDeReference();
        $this->ajouter($ligne, [F::operation($ligne, TypeOperation::Change, '2026-02-02', null, null, self::nouvelImport())]);

        $page = $this->page('/');
        // Entre le message des lignes à corriger et les chiffres clés.
        self::assertSame(['lignes-a-corriger', 'periode-calcul', 'chiffres-cles'], $page->filter('#lignes-a-corriger, #periode-calcul, #chiffres-cles')->extract(['id']));
        self::assertSame('Période de calcul', $page->filter('#periode-calcul h2')->text());
        self::assertSame(['Début', 'Fin'], self::textes($page, '#formulaire-periode label'));
        self::assertSame(['date', 'date'], $page->filter('#formulaire-periode input[id^="periode-"]')->extract(['type']));
        self::assertSame(['2021-01-05', '2026-12-01'], self::dates($page));

        $page = $this->client->submit($page->selectButton('Appliquer')->form(['debut' => '2024-01-01', 'fin' => '2025-12-31']));

        self::assertResponseIsSuccessful();
        self::assertSame(['2024-01-01', '2025-12-31'], self::dates($page));
        self::assertSame('Gain de la période', $page->filter('#chiffre-gain-total dt')->text());
    }

    #[TestDox('RG-276 — Raccourcis : « 1 an » appliqué et signalé ; pas de « 3 ans » avec une première opération récente')]
    public function testRG276Raccourcis(): void
    {
        $this->ligneDeReference();

        $page = $this->page('/');
        self::assertSame(['Cette année', '1 an', '3 ans', 'Depuis le début'], self::textes($page, '.raccourcis a'));
        self::assertSame(['Depuis le début'], self::textes($page, '.raccourcis a[aria-current]'));
        self::assertSame(['false', 'false', 'false', 'false'], $page->filter('.raccourcis a')->extract(['data-turbo-prefetch']));

        $page = $this->client->click($page->selectLink('1 an')->link());

        self::assertSame(['2025-12-01', '2026-12-01'], self::dates($page));
        self::assertSame(['1 an'], self::textes($page, '.raccourcis a[aria-current]'));
    }

    #[TestDox('RG-276 — Première opération récente : « Cette année », « 1 an » et « Depuis le début », sans « 3 ans »')]
    public function testRG276PremiereOperationRecente(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '100', '2026-12-01');
        $this->enregistrer($ligne, [F::achat($ligne, '2025-03-15', '10', '-1000', self::nouvelImport())]);

        self::assertSame(['Cette année', '1 an', 'Depuis le début'], self::textes($this->page('/'), '.raccourcis a'));
    }

    #[TestDox('RG-277 — Depuis le début : sans paramètre comme avec ses deux dates saisies (CL-9) ; fin hier, période choisie (CL-11)')]
    public function testRG277DepuisLeDebut(): void
    {
        $this->ligneDeReference();

        $sans = $this->page('/');
        self::assertSame(['Depuis le début'], self::textes($sans, '.raccourcis a[aria-current]'));
        self::assertCount(0, $sans->filter('#chiffre-rendement-periode'));
        $avec = $this->page('/?debut=2021-01-05&fin=2026-12-01');
        self::assertSame($sans->filter('#page-liste')->text(), $avec->filter('#page-liste')->text());
        self::assertSame(['Depuis le début'], self::textes($avec, '.raccourcis a[aria-current]'));

        $hier = $this->page('/?debut=2021-01-05&fin=2026-11-30');
        self::assertSame('Gain de la période', $hier->filter('#chiffre-gain-total dt')->text());
        self::assertSame('Valeur au 30/11/2026', $hier->filter('#chiffre-valeur-actuelle dt')->text());
        self::assertSame([], self::textes($hier, '.raccourcis a[aria-current]'));
    }

    #[TestDox('RG-277 / RG-288 — CL-10 : tout l\'historique saisi avec une ligne détenue sans cours, « — » comme « Depuis le début »')]
    public function testRG277LigneSansCours(): void
    {
        $this->ligneDeReference();
        $this->detenue('Beta', 'FR0000000002', null);

        $page = $this->page('/?debut=2021-01-05&fin=2026-12-01');

        self::assertSame('—', self::chiffre($page, 'chiffre-gain-total'));
        self::assertSame('—', self::chiffre($page, 'chiffre-valeur-actuelle'));
        self::assertCount(0, $page->filter('#lignes-ecartees'));
    }

    #[TestDox('RG-278 — Début le jour de la première opération, même exclue (CL-12) ou sur titres (CL-13)')]
    #[DataProvider('premieresOperations')]
    public function testRG278PremiereOperation(string $premiere): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '100', '2026-12-01');
        $import = self::nouvelImport();
        $this->enregistrer($ligne, [
            'exclue' === $premiere
                ? F::exclue(F::achat($ligne, '2021-01-05', '10', '-500', $import))
                : ('titres' === $premiere
                    ? F::operation($ligne, TypeOperation::Change, '2021-01-05', null, null, $import)
                    : F::achat($ligne, '2021-01-05', '10', '-500', $import)),
            F::achat($ligne, '2024-01-08', '10', '-1000', $import),
        ]);
        $this->conserver($ligne, ['2025-12-31' => '100']);

        $page = $this->page('/?debut=2021-01-05&fin=2025-12-31');
        self::assertCount(0, $page->filter('.erreur-champ'));
        self::assertSame(['2021-01-05', '2025-12-31'], self::dates($page));
        self::assertSame('retenue' === $premiere ? '1 500,00 €' : '1 000,00 €', self::chiffre($page, 'chiffre-total-investi'));

        $page = $this->page('/?debut=2021-01-04&fin=2025-12-31');
        self::assertSame('La date de début doit être au plus tôt le 05/01/2021, date de votre première opération.'.self::SUFFIXE, $page->filter('#erreur-debut')->text());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function premieresOperations(): iterable
    {
        yield 'retenue' => ['retenue'];
        yield 'exclue du calcul' => ['exclue'];
        yield 'opération sur titres' => ['titres'];
    }

    /**
     * @param array{string, string} $saisie
     * @param array<string, string> $messages identifiant du message => texte
     * @param array{string, string} $champs
     */
    #[TestDox('RG-279 — Période refusée : message sous le champ, saisie gardée, chiffres depuis le début (CL-16, CL-17, CL-19)')]
    #[DataProvider('periodesRefusees')]
    public function testRG279PeriodeRefusee(array $saisie, array $messages, array $champs, string $premier = 'periode-debut'): void
    {
        $this->ligneDeReference();
        $depuisLeDebut = $this->page('/')->filter('#chiffres-cles')->text();

        $page = $this->page('/?'.http_build_query(['debut' => $saisie[0], 'fin' => $saisie[1]]));

        $affiches = [];
        foreach ($page->filter('.erreur-champ') as $message) {
            \assert($message instanceof \DOMElement);
            $affiches[$message->getAttribute('id')] = $message->textContent;
        }
        self::assertSame($messages, $affiches);
        self::assertSame($champs, self::dates($page));
        self::assertSame($depuisLeDebut, $page->filter('#chiffres-cles')->text());
        self::assertSame(['Depuis le début'], self::textes($page, '.raccourcis a[aria-current]'));

        // Chaque champ en erreur est relié à son message ; la sélection va sur le premier.
        foreach (['debut', 'fin'] as $nom) {
            $champ = $page->filter('#periode-'.$nom);
            $enErreur = isset($messages['erreur-'.$nom]);
            self::assertSame($enErreur ? 'true' : null, $champ->attr('aria-invalid'), $nom);
            self::assertSame($enErreur ? 'erreur-'.$nom : null, $champ->attr('aria-describedby'), $nom);
        }
        self::assertSame([$premier], $page->filter('#formulaire-periode [autofocus]')->extract(['id']));
    }

    /**
     * @return iterable<string, array{0: array{string, string}, 1: array<string, string>, 2: array{string, string}, 3?: string}>
     */
    public static function periodesRefusees(): iterable
    {
        yield 'début trop ancien (scénario)' => [
            ['2020-01-01', '2025-12-31'],
            ['erreur-debut' => 'La date de début doit être au plus tôt le 05/01/2021, date de votre première opération.'.self::SUFFIXE],
            ['2020-01-01', '2025-12-31'],
        ];
        yield 'CL-16 : jour inexistant' => [
            ['2025-02-31', '2025-12-31'],
            ['erreur-debut' => 'Saisissez une date de début valide.'.self::SUFFIXE],
            ['', '2025-12-31'],
        ];
        yield 'CL-16 : fin vide' => [
            ['2025-01-01', ''],
            ['erreur-fin' => 'Saisissez une date de fin valide.'.self::SUFFIXE],
            ['2025-01-01', ''],
            'periode-fin',
        ];
        yield 'CL-17 : deux dates fausses' => [
            ['abc', '2027-01-01'],
            [
                'erreur-debut' => 'Saisissez une date de début valide.'.self::SUFFIXE,
                'erreur-fin' => 'La date de fin doit être au plus tard aujourd\'hui.',
            ],
            ['', '2027-01-01'],
        ];
    }

    #[TestDox('RG-279 — Import supprimé : le début devient trop ancien, message et panneau sans erreur (CL-23) ; panneau ouvert, pas de sélection sur le champ')]
    public function testRG279ImportSupprime(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '100', '2026-12-01');
        $ancien = self::nouvelImport();
        $this->enregistrer($ligne, [F::achat($ligne, '2024-01-08', '10', '-1000', $ancien)]);
        $this->ajouter($ligne, [F::achat($ligne, '2024-06-15', '1', '-100', self::nouvelImport())]);
        $requete = '?debut=2024-03-01&fin=2025-12-31';
        self::assertCount(0, $this->page('/'.$requete)->filter('.erreur-champ'));

        $this->supprimerImport($this->entityManager()->find($ancien::class, $ancien->getId()) ?? $ancien);
        $message = 'La date de début doit être au plus tôt le 15/06/2024, date de votre première opération.'.self::SUFFIXE;

        self::assertSame($message, $this->page('/'.$requete)->filter('#erreur-debut')->text());
        $panneau = $this->panneau($ligne, $requete);
        self::assertCount(0, $panneau->filter('#rappel-periode'));
        $secours = $this->page('/ligne/'.self::id($ligne).$requete);
        self::assertSame($message, $secours->filter('#erreur-debut')->text());
        self::assertCount(0, $secours->filter('#formulaire-periode [autofocus]'));
    }

    private function ligneDeReference(): \App\Entity\Ligne
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '120', '2026-12-01');
        $this->enregistrer($ligne, [F::achat($ligne, '2021-01-05', '10', '-600', self::nouvelImport())]);
        $this->conserver($ligne, ['2023-12-29' => '90', '2025-12-31' => '100', '2026-11-30' => '110']);

        return $ligne;
    }

    /**
     * @return array{string, string}
     */
    private static function dates(Crawler $page): array
    {
        return [(string) $page->filter('#periode-debut')->attr('value'), (string) $page->filter('#periode-fin')->attr('value')];
    }
}
