<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Tous les écrans avant et après la saisie des actions reçues : rien d'autre ne change que ce que les règles décrivent (RG-252 à RG-261),
 * et leur nombre de requêtes ne dépend pas du nombre de réceptions. Données fictives.
 */
final class ActionsRecuesEcransTest extends TestActionsRecues
{
    private const array SECTIONS = ['resume', 'avertissement-titres', 'chiffres-ligne', 'frise', 'periodes', 'anciens-titres', 'actions-recues', 'flux-retenus', 'operations'];

    private const array CHIFFRES = ['total-investi', 'total-percu', 'argent-net-engage', 'valeur-actuelle', 'gain-total', 'performance', 'cw8'];

    /**
     * @return iterable<string, array{bool, string}>
     */
    public static function situations(): iterable
    {
        foreach (['vendues' => true, 'encore détenues' => false] as $nom => $vendues) {
            yield $nom.', sans chaîne' => [$vendues, 'aucune'];
            yield $nom.', titre d\'origine ancien titre' => [$vendues, 'origine'];
            yield $nom.', titre reçu ancien titre' => [$vendues, 'recu'];
        }
    }

    #[DataProvider('situations')]
    #[TestDox('RG-256 / RG-15 — Avant et après la saisie : seules les différences attendues sur tous les écrans')]
    public function testRG256TousLesEcrans(bool $vendues, string $chaine): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->ajouter($delta, F::dividende($this->ligne(self::DELTA), '2023-07-03', '4', self::nouvelImport()));
        $racineGamma = $gamma;
        $racineDelta = $delta;
        if ('origine' === $chaine) {
            $racineGamma = $this->creer('Gamma NV', self::NV, '1', '2024-01-02', '-10');
            $this->rattacher($gamma, $racineGamma, '2024-04-02', '60', '60');
        }
        if ('recu' === $chaine) {
            $racineDelta = $this->creer('Delta NV', self::BETA);
            $this->rattacher($delta, $racineDelta, '2024-04-02', '12', '12');
        }
        if ($vendues) {
            $this->vente($racineDelta, '2024-09-16', '12', '330');
        }
        $this->scission($gamma);
        $avant = $this->releve($racineGamma, $racineDelta);

        $this->envoyer($this->boite($racineGamma, self::SAISIR), ['titre' => $this->idDe($delta), 'nombre' => '12']);
        $apres = $this->releve($racineGamma, $racineDelta);

        // Lignes à corriger (RG-245) : la scission n'y est plus, ni le manque d'actions d'un titre vendu.
        self::assertStringContainsString('1 événement de titres non pris en compte', $avant['a-corriger']);
        self::assertSame('', $apres['a-corriger']);
        // Ligne du titre d'origine dans la liste : seule la mention de l'événement disparaît.
        self::assertStringContainsString(' · 1 événement de titres non pris en compte', $avant['origine ligne']);
        self::assertSame(str_replace(' · 1 événement de titres non pris en compte', '', $avant['origine ligne']), $apres['origine ligne']);
        // « Portefeuille actuel » et « Objectifs de cours » : le titre reçu y entre tant qu'il est détenu, rien d'autre.
        foreach (['portefeuille', 'objectifs'] as $ecran) {
            $attendus = $vendues ? $avant[$ecran] : self::avec($avant[$ecran], $racineDelta->isin);
            self::assertSame($attendus, $apres[$ecran], $ecran);
        }
        // Panneau d'un import : libellés simples, aucune trace de la saisie.
        self::assertSame($avant['import'], $apres['import']);
        // La confirmation compte une saisie de plus (et le rattachement de Gamma, ligne créée par le seul import), et les mêmes lignes.
        $saisies = 'origine' === $chaine ? 1 : 0;
        self::assertSame(str_replace($saisies.' effet(s)', ($saisies + 1).' effet(s)', $avant['suppression']), $apres['suppression']);
        foreach (['total-investi', 'total-percu', 'argent-net-engage'] as $chiffre) {
            self::assertSame($avant['chiffre '.$chiffre], $apres['chiffre '.$chiffre], $chiffre);
        }
        // La valeur et le gain montent de 12 fois le cours de la ligne tant que les actions sont détenues (27,50 €, ou 10 € pour « Delta NV »),
        // et ne bougent pas une fois vendues.
        $montee = 'recu' === $chaine ? 12000 : 33000;
        foreach (['valeur-actuelle', 'gain-total'] as $chiffre) {
            self::assertSame($vendues ? 0 : $montee, self::centimes($apres['chiffre '.$chiffre]) - self::centimes($avant['chiffre '.$chiffre]), $chiffre);
        }
        // Panneau du titre d'origine : ni chiffre, ni période, ni ancien titre ne change.
        foreach (['resume', 'chiffres-ligne', 'periodes', 'anciens-titres', 'actions-recues'] as $section) {
            self::assertSame($avant['origine '.$section], $apres['origine '.$section], $section);
        }
        self::assertStringNotContainsString('actions Delta', $avant['origine operations']);
        self::assertStringContainsString('(12 actions Delta reçues)', $apres['origine operations']);
        self::assertSame('', $apres['origine avertissement-titres']);
        self::assertSame('', $avant['reçu actions-recues']);
        self::assertStringContainsString('12 actions reçues de Gamma · '.self::GAMMA.' le 12/06/2023', $apres['reçu actions-recues']);
        // Panneau du titre reçu : mêmes opérations importées. Ancien titre d'une chaîne, les actions reçues suivent son rattachement (RG-255).
        if ('recu' === $chaine) {
            self::assertStringContainsString('12 actions remplacées par 12', $apres['reçu anciens-titres']);
        } else {
            self::assertSame($avant['reçu anciens-titres'], $apres['reçu anciens-titres']);
            self::assertSame($avant['reçu operations'], $apres['reçu operations']);
        }
    }

    #[TestDox('RG-252 / RG-255 — Nombre de requêtes identique avec une et plusieurs réceptions sur plusieurs lignes')]
    public function testRG255NombreDeRequetes(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $echo = $this->delta(instrument: 'Echo', isin: self::BETA);
        $this->recevoir($this->scission($gamma), $delta);
        $pages = ['/', '/portefeuille', '/objectifs', '/ligne/'.$gamma->getId(), '/ligne/'.$delta->getId()];
        $avant = array_map($this->nombreDeRequetes(...), $pages);

        $this->recevoir($this->scission($gamma, '2022-06-13'), $delta);
        $this->recevoir($this->scission($gamma, '2022-06-14'), $echo);
        $zeta = $this->creer('Zeta', self::ALPHA, '1');
        $this->recevoir($this->scission($zeta), $delta);
        $this->recevoir($this->scission($zeta, '2022-06-15'), $echo);

        self::assertSame($avant, array_map($this->nombreDeRequetes(...), $pages));
    }

    /**
     * Texte de chaque partie de chaque écran ; une partie absente est vide.
     *
     * @return array<string, string>
     */
    private function releve(Ligne $racineGamma, Ligne $racineDelta): array
    {
        $liste = $this->liste();
        $releve = [];
        foreach (self::CHIFFRES as $chiffre) {
            $releve['chiffre '.$chiffre] = $this->chiffre($liste, $chiffre);
        }
        foreach (['origine' => $racineGamma, 'reçu' => $racineDelta] as $role => $ligne) {
            $panneau = $this->panneau($this->ligne($ligne->isin));
            foreach (self::SECTIONS as $section) {
                $releve[$role.' '.$section] = self::contenu($panneau, '#'.$section);
            }
        }
        $releve['a-corriger'] = self::contenu($liste, '#lignes-a-corriger');
        $releve['origine ligne'] = self::contenu($liste, 'tr.ligne[data-isin="'.$racineGamma->isin.'"]');
        $releve['portefeuille'] = self::codes($this->liste('/portefeuille'), 'li.repartition-ligne');
        $releve['objectifs'] = self::codes($this->liste('/objectifs'), '#objectifs tbody tr');
        $releve['import'] = self::contenu($this->liste('/imports/'.$this->import->getId()), 'dialog.panneau');
        $releve['suppression'] = self::contenu($this->liste('/imports/'.$this->import->getId().'/suppression'), '#confirmation');

        return $releve;
    }

    private static function contenu(Crawler $page, string $selecteur): string
    {
        return $page->filter($selecteur)->count() > 0 ? $page->filter($selecteur)->text() : '';
    }

    /**
     * Codes ISIN des lignes d'un écran, triés et séparés par une espace.
     */
    private static function codes(Crawler $page, string $selecteur): string
    {
        $codes = $page->filter($selecteur)->each(static fn (Crawler $c): string => (string) $c->attr('data-isin'));
        sort($codes);

        return implode(' ', $codes);
    }

    private static function avec(string $codes, string $isin): string
    {
        $liste = [...explode(' ', $codes), $isin];
        sort($liste);

        return implode(' ', $liste);
    }

    private static function centimes(string $montant): int
    {
        return (int) preg_replace('/[^0-9-]/', '', $montant);
    }
}
