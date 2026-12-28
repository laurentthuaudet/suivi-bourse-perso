<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\EffetTitres;
use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Parcours des saisies d'effets et de rattachements par les boutons du panneau et leurs boîtes ; données fictives.
 */
abstract class TestEffets extends TestFonctionnel
{
    protected const string ALPHA = 'FR0000000001';
    protected const string NV = 'NL0000000002';
    protected const string BETA = 'FR0000000009';
    protected const string GAMMA = 'DE0000000003';

    protected Import $import;

    protected function setUp(): void
    {
        parent::setUp();
        $this->import = self::nouvelImport();
    }

    /**
     * Une ligne avec un achat, s'il est demandé ; sans lui, la ligne n'a que les opérations ajoutées ensuite.
     */
    protected function creer(string $instrument, string $isin, ?string $quantite = null, string $date = '2021-01-05', string $montant = '-1000', ?Import $import = null): Ligne
    {
        $ligne = F::ligne($instrument, $isin, '10', '2026-12-01');

        return $this->enregistrer($ligne, null === $quantite ? [] : [F::achat($ligne, $date, $quantite, $montant, $import ?? $this->import)]);
    }

    protected function alpha(string $quantite = '1000'): Ligne
    {
        return $this->creer('Alpha', self::ALPHA, $quantite);
    }

    protected function ajouter(Ligne $ligne, Operation $operation): Operation
    {
        $this->enregistrer($this->ligne($ligne->isin), [$operation]);

        return $operation;
    }

    protected function evenement(Ligne $ligne, string $date, TypeOperation $type = TypeOperation::Regroupement, ?string $montant = null, ?Import $import = null): Operation
    {
        return $this->ajouter($ligne, F::operation($this->ligne($ligne->isin), $type, $date, null, $montant, $import ?? $this->importPersistant()));
    }

    protected function panneau(Ligne $ligne): Crawler
    {
        $crawler = $this->client->request('GET', '/ligne/'.$ligne->getId(), server: ['HTTP_TURBO_FRAME' => 'panneau']);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    /**
     * Boîte ouverte par le bouton du panneau qui porte ce nom accessible, ou ce libellé pour « Rattacher à un autre titre ».
     */
    protected function boite(Ligne $ligne, string $nom): Crawler
    {
        $bouton = $this->bouton($this->panneau($ligne), $nom);
        self::assertCount(1, $bouton, 'Bouton « '.$nom.' » introuvable.');
        $crawler = $this->client->submit($bouton->form());
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    protected function bouton(Crawler $panneau, string $nom): Crawler
    {
        return $panneau->filter('button')->reduce(static fn (Crawler $b): bool => $nom === ($b->attr('aria-label') ?? $b->text()));
    }

    /**
     * Envoi de la boîte ; une saisie acceptée est suivie jusqu'à la page à jour.
     *
     * @param array<string, string> $champs `nombre`, `titre` (identifiant), `date`
     */
    protected function valider(Crawler $boite, array $champs = []): Crawler
    {
        $formulaire = $boite->selectButton('Enregistrer')->form();
        $formulaire->disableValidation();
        foreach ($champs as $nom => $valeur) {
            $formulaire['effet['.$nom.']'] = $valeur;
        }
        $crawler = $this->client->submit($formulaire);

        return $this->client->getResponse()->isRedirect() ? $this->suivre() : $crawler;
    }

    /**
     * Clic sur un bouton d'écriture du panneau.
     */
    protected function cliquer(Crawler $panneau, string $nom): Crawler
    {
        $bouton = $this->bouton($panneau, $nom);
        self::assertCount(1, $bouton, 'Bouton « '.$nom.' » introuvable.');
        $this->client->submit($bouton->form());

        return $this->suivre();
    }

    protected function suivre(): Crawler
    {
        $crawler = $this->client->followRedirect();
        while ($this->client->getResponse()->isRedirect()) {
            $crawler = $this->client->followRedirect();
        }
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    protected function liste(string $adresse = '/'): Crawler
    {
        $crawler = $this->client->request('GET', $adresse);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    protected static function quantite(Crawler $panneau): string
    {
        return $panneau->filter('#resume .quantite')->text();
    }

    /**
     * @return list<string> boutons de la colonne « Calcul » de l'opération dont le libellé commence ainsi
     */
    protected static function boutons(Crawler $panneau, string $libelle): array
    {
        return $panneau->filter('#historique tr.element')
            ->reduce(static fn (Crawler $tr): bool => str_starts_with($tr->filter('.libelle')->text(), $libelle))
            ->filter('td.calcul button')->each(static fn (Crawler $b): string => $b->text());
    }

    /**
     * @return list<string>
     */
    protected static function textes(Crawler $crawler, string $selecteur): array
    {
        return $crawler->filter($selecteur)->each(static fn (Crawler $e): string => $e->text());
    }

    /**
     * @return list<string> erreurs de la boîte : celles de la boîte, puis celles de chaque champ
     */
    protected static function erreurs(Crawler $boite): array
    {
        return self::textes($boite, '.boite-erreurs p');
    }

    /**
     * Effets et rattachements enregistrés, dans l'ordre de leur saisie.
     *
     * @return list<array{string|null, string, string, string}> nouveau code ISIN, date, quantité avant, nombre
     */
    protected function saisies(): array
    {
        $this->entityManager()->clear();

        return array_map(
            static fn (EffetTitres $e): array => [$e->ligneCible?->isin, $e->date->format('Y-m-d'), (string) $e->quantiteAvant(), (string) $e->quantiteApres()],
            $this->entityManager()->getRepository(EffetTitres::class)->findBy([], ['id' => 'ASC']),
        );
    }

    /**
     * Pose un effet ou un rattachement directement en base.
     */
    protected function poser(EffetTitres $saisie): EffetTitres
    {
        $em = $this->entityManager();
        $em->persist($saisie);
        $em->flush();

        return $saisie;
    }

    protected function rattacher(Ligne $ancien, Ligne $cible, string $date, string $avant, string $apres): EffetTitres
    {
        return $this->poser(EffetTitres::rattachement($this->ligne($ancien->isin), $this->ligne($cible->isin), new \DateTimeImmutable($date), F::nombre($avant), F::nombre($apres)));
    }

    private function importPersistant(): Import
    {
        $em = $this->entityManager();
        if (!$em->contains($this->import)) {
            $id = $this->import->getId();
            $this->import = null === $id ? $this->import : ($em->find(Import::class, $id) ?? self::nouvelImport());
        }

        return $this->import;
    }
}
