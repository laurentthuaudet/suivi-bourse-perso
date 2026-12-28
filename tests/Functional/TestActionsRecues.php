<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\ActionsRecues;
use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Actions reçues lors d'une scission, données fictives : 60 Gamma achetées 3 000 € et valant 2 900 € ; 12 Delta reçues, cotées 27,50 €.
 */
abstract class TestActionsRecues extends TestEffets
{
    protected const string DELTA = 'FR0000000028';
    protected const string JOUR = '2023-06-12';
    protected const string SCISSION = 'Scission ou distribution de BSA du 12/06/2023';
    protected const string SAISIR = 'Saisir les actions reçues : '.self::SCISSION;
    protected const string MODIFIER = 'Modifier les actions reçues : '.self::SCISSION;
    protected const string ANNULER = 'Annuler les actions reçues : '.self::SCISSION;

    protected function gamma(): Ligne
    {
        $ligne = F::ligne('Gamma', self::GAMMA, '48.333333', '2026-12-01');

        return $this->enregistrer($ligne, [F::achat($ligne, '2022-01-03', '60', '-3000', $this->import)]);
    }

    /**
     * Ligne Delta cotée 27,50 € (ou sans cours), avec les seules opérations ajoutées ensuite.
     */
    protected function delta(?string $cours = '27.50', string $instrument = 'Delta', string $isin = self::DELTA): Ligne
    {
        return $this->enregistrer(F::ligne($instrument, $isin, $cours, null === $cours ? null : '2026-12-01'), []);
    }

    protected function scission(Ligne $titre, string $date = self::JOUR, ?string $montant = null, ?Import $import = null): Operation
    {
        return $this->evenement($titre, $date, TypeOperation::Scission, $montant, $import);
    }

    protected function vente(Ligne $titre, string $date = '2023-09-15', string $quantite = '12', string $montant = '330', ?Import $import = null): Operation
    {
        return $this->ajouter($titre, F::vente($this->ligne($titre->isin), $date, $quantite, $montant, $import ?? self::nouvelImport()));
    }

    /**
     * Pose des actions reçues directement en base.
     */
    protected function recevoir(Operation $scission, Ligne $titre, string $nombre = '12'): ActionsRecues
    {
        $em = $this->entityManager();
        $evenement = $em->find(Operation::class, $scission->getId()) ?? throw new \LogicException('Scission absente.');
        $reception = new ActionsRecues($evenement, $this->ligne($titre->isin), F::nombre($nombre));
        $em->persist($reception);
        $em->flush();

        return $reception;
    }

    /**
     * Envoi de la boîte des actions reçues ; une saisie acceptée est suivie jusqu'à la page à jour.
     *
     * @param array<string, string> $champs `titre` (identifiant, 0 pour un titre absent), `nom`, `isin`, `nombre`
     */
    protected function envoyer(Crawler $boite, array $champs): Crawler
    {
        $formulaire = $boite->selectButton('Enregistrer')->form();
        $formulaire->disableValidation();
        foreach ($champs as $nom => $valeur) {
            $formulaire['actions_recues['.$nom.']'] = $valeur;
        }
        $crawler = $this->client->submit($formulaire);

        return $this->client->getResponse()->isRedirect() ? $this->suivre() : $crawler;
    }

    protected function idDe(Ligne $titre): string
    {
        return (string) $this->ligne($titre->isin)->getId();
    }

    /**
     * @return list<array{string, string}> actions reçues enregistrées, dans l'ordre de leur saisie : code ISIN du titre reçu et nombre
     */
    protected function recues(): array
    {
        $this->entityManager()->clear();

        return array_map(
            static fn (ActionsRecues $r): array => [$r->ligne->isin, (string) $r->quantite()],
            $this->entityManager()->getRepository(ActionsRecues::class)->findBy([], ['id' => 'ASC']),
        );
    }

    /**
     * @return list<string> noms des lignes de la liste, triés
     */
    protected function noms(): array
    {
        $noms = self::textes($this->liste(), '#lignes tr.ligne .instrument a');
        sort($noms);

        return $noms;
    }

    protected function chiffre(Crawler $liste, string $id): string
    {
        return $liste->filter('#chiffre-'.$id.' dd')->first()->text();
    }
}
