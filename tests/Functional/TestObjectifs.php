<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Ligne;
use App\Entity\ObjectifCours;
use App\Tests\Support\Fabrique as F;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\DomCrawler\Field\InputFormField;
use Symfony\Component\DomCrawler\Form;

/**
 * Outils communs aux tests de la page « Objectifs de cours » (RG-141 à RG-154) : lignes détenues ou soldées avec leur cours,
 * objectifs enregistrés, saisie dans le formulaire du tableau.
 */
abstract class TestObjectifs extends TestFonctionnel
{
    protected const string LVMH = 'FR0000121014';
    protected const string NVIDIA = 'US67066G1040';
    protected const string AIR_LIQUIDE = 'FR0000120073';
    protected const string SANOFI = 'FR0000120578';
    protected const string REFUS = 'L\'objectif doit être un nombre strictement positif, inférieur à 10 000 000, avec au plus 4 décimales.';
    protected const string ORDRE = 'Les objectifs doivent aller du plus bas au plus haut : bas, central, haut.';
    protected const string ENREGISTRES = 'Objectifs enregistrés.';
    protected const string AUCUN_ENREGISTRE = 'Aucun objectif n\'a été enregistré : corrigez les valeurs signalées.';

    /**
     * Ligne détenue ; `$cours` est le cours dans la devise de cotation, `$coursEur` sa valeur en euros (le même par défaut).
     */
    protected function detenue(string $nom, string $isin, ?string $cours = null, string $devise = 'EUR', string $quantite = '1', string $date = '2026-12-01', ?string $symbole = 'SYM:xpar', ?string $coursEur = null): Ligne
    {
        $ligne = F::ligne($nom, $isin, null, null, $symbole);
        if (null !== $cours) {
            $ligne->enregistrerCours(F::nombre($coursEur ?? $cours), new \DateTimeImmutable($date), F::nombre($cours), $devise, F::nombre('1'));
        }

        return $this->enregistrer($ligne, [F::achat($ligne, '2026-01-05', $quantite, '-100', self::nouvelImport())]);
    }

    protected function soldee(string $nom, string $isin): Ligne
    {
        $ligne = F::ligne($nom, $isin);
        $import = self::nouvelImport();

        return $this->enregistrer($ligne, [F::achat($ligne, '2026-01-05', '1', '-100', $import), F::vente($ligne, '2026-02-05', '1', '120', $import)]);
    }

    /**
     * Objectifs et coche enregistrés directement en base (jeu de données).
     */
    protected function objectifs(Ligne $ligne, ?string $bas, ?string $central, ?string $haut, bool $nonApplicable = false): void
    {
        $objectif = new ObjectifCours($ligne);
        $objectif->definir(
            null === $bas ? null : F::nombre($bas),
            null === $central ? null : F::nombre($central),
            null === $haut ? null : F::nombre($haut),
            $nonApplicable,
        );
        $this->entityManager()->persist($objectif);
        $this->entityManager()->flush();
    }

    /**
     * Objectifs enregistrés d'une ligne : bas, central, haut, coche ; `null` sans rangée.
     *
     * @return array{bas: ?string, central: ?string, haut: ?string, na: bool}|null
     */
    protected function enBase(string $isin): ?array
    {
        $rangee = $this->entityManager()->getConnection()->fetchAssociative(
            'SELECT o.bas, o.central, o.haut, o.non_applicable FROM objectif_cours o JOIN ligne l ON l.id = o.ligne_id WHERE l.isin = :isin',
            ['isin' => $isin],
        );
        if (false === $rangee) {
            return null;
        }

        return [
            'bas' => self::texteOuNul($rangee['bas']),
            'central' => self::texteOuNul($rangee['central']),
            'haut' => self::texteOuNul($rangee['haut']),
            'na' => (bool) $rangee['non_applicable'],
        ];
    }

    protected function nombreDeRangees(): int
    {
        $nombre = $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM objectif_cours');

        return \is_int($nombre) ? $nombre : throw new \UnexpectedValueException('Nombre illisible.');
    }

    private static function texteOuNul(mixed $valeur): ?string
    {
        return null === $valeur ? null : (\is_string($valeur) || \is_int($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Valeur illisible.'));
    }

    protected function ouvrir(): Crawler
    {
        $page = $this->client->request('GET', '/objectifs');
        self::assertResponseIsSuccessful();

        return $page;
    }

    /**
     * Formulaire du tableau, rempli : `[code ISIN => ['bas' => '10,8', 'central' => ..., 'haut' => ..., 'na' => true]]`, les clés absentes restent telles quelles.
     *
     * @param array<string, array{bas?: string, central?: string, haut?: string, na?: bool}> $saisies
     */
    protected function formulaire(Crawler $page, array $saisies): Form
    {
        $formulaire = $page->filter('#formulaire-objectifs')->form();
        foreach ($saisies as $isin => $champs) {
            $id = $this->ligne($isin)->getId();
            foreach (['bas', 'central', 'haut'] as $champ) {
                if (isset($champs[$champ])) {
                    $texte = $formulaire[\sprintf('objectifs[l%d][%s]', $id, $champ)];
                    self::assertInstanceOf(InputFormField::class, $texte);
                    $texte->setValue($champs[$champ]);
                }
            }
            if (isset($champs['na'])) {
                $case = $formulaire[\sprintf('objectifs[l%d][na]', $id)];
                self::assertInstanceOf(ChoiceFormField::class, $case);
                if ($champs['na']) {
                    $case->tick();
                } else {
                    $case->untick();
                }
            }
        }

        return $formulaire;
    }

    /**
     * Saisit puis enregistre ; la page rendue est celle de la réponse (redirection suivie).
     *
     * @param array<string, array{bas?: string, central?: string, haut?: string, na?: bool}> $saisies
     */
    protected function enregistrerLaSaisie(array $saisies): Crawler
    {
        $page = $this->client->submit($this->formulaire($this->ouvrir(), $saisies));

        return $this->client->getResponse()->isRedirect() ? $this->client->followRedirect() : $page;
    }

    /**
     * Nom d'instrument, dans l'ordre du tableau.
     *
     * @return list<string>
     */
    protected static function instruments(Crawler $page): array
    {
        return $page->filter('#objectifs tbody tr .nom')->each(static fn (Crawler $c): string => $c->text());
    }

    protected static function cellule(Crawler $crawler, string $isin, string $colonne): string
    {
        return $crawler->filter(\sprintf('#objectifs tr[data-isin="%s"] td.%s', $isin, $colonne))->text();
    }

    protected static function champ(Crawler $page, string $isin, string $champ): string
    {
        return (string) $page->filter(\sprintf('#objectifs tr[data-isin="%s"] td.objectif-%s input', $isin, $champ))->attr('value');
    }

    /**
     * @return list<string>
     */
    protected static function erreurs(Crawler $page, string $isin): array
    {
        return $page->filter(\sprintf('#objectifs tr[data-isin="%s"] .erreur-champ', $isin))->each(static fn (Crawler $c): string => $c->text());
    }

    protected static function chiffre(Crawler $page, string $id): string
    {
        return $page->filter('#'.$id.' dd')->text();
    }
}
