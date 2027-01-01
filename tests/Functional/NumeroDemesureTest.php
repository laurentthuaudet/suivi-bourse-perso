<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Controller\EffetTitresController;
use App\Controller\ImportsController;
use App\Controller\LigneController;
use App\Entity\Import;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Form\BoutonPanneauType;
use App\Import\SuppressionImport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Numéro trop grand pour exister, dans le chemin ou les paramètres d'une adresse (RG-273) ; 2147483647 est le plus grand numéro possible.
 */
final class NumeroDemesureTest extends TestEffets
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function numeros(): iterable
    {
        yield 'RG-273 — plus grand numéro possible, sans élément' => ['2147483647'];
        yield 'RG-273 — un de plus que le plus grand' => ['2147483648'];
        yield 'RG-273 — onze chiffres' => ['99999999999'];
        yield 'RG-273 — trente chiffres' => ['123456789012345678901234567890'];
    }

    #[DataProvider('numeros')]
    #[TestDox('RG-273 / RG-37 — Numéro de ligne, à l\'ouverture du panneau et pour chaque boîte ou bouton : « Cette ligne n\'existe plus. »')]
    public function testRG273Ligne(string $numero): void
    {
        $adresses = [
            ['GET', ''],
            ['GET', '/division/1'], ['POST', '/division/1'],
            ['POST', '/operation/1/exclusion'], ['POST', '/operation/1/reintegration'], ['POST', '/reintegration'],
            ['GET', '/operation/1/effet'], ['POST', '/operation/1/effet'],
            ['GET', '/rattachement'], ['POST', '/rattachement'],
            ['GET', '/rattachement/1'], ['POST', '/rattachement/1'],
            ['POST', '/effet/1/annulation'],
            ['POST', '/operation/1/traitement'], ['POST', '/operation/1/remise-a-traiter'],
            ['GET', '/operation/1/actions-recues'], ['POST', '/operation/1/actions-recues'],
            ['POST', '/actions-recues/1/annulation'],
            // La ligne prime sur l'élément, démesuré lui aussi.
            ['POST', '/operation/'.$numero.'/exclusion'], ['GET', '/division/'.$numero],
        ];

        foreach ($adresses as [$methode, $suite]) {
            $this->exigerLeMessage($methode, '/ligne/'.$numero.$suite, '/', LigneController::LIGNE_SUPPRIMEE);
        }
    }

    #[DataProvider('numeros')]
    #[TestDox('RG-273 / RG-38 — Numéro de division, à l\'ouverture de la boîte du ratio et à l\'enregistrement')]
    public function testRG273Division(string $numero): void
    {
        $alpha = $this->alpha();

        foreach (['GET', 'POST'] as $methode) {
            $this->exigerLeMessage($methode, '/ligne/'.$alpha->getId().'/division/'.$numero, '/ligne/'.$alpha->getId(), LigneController::DIVISION_SUPPRIMEE);
        }
    }

    #[DataProvider('numeros')]
    #[TestDox('RG-273 / RG-98 — Numéro d\'opération à exclure ou à réintégrer : « Cette opération n\'existe plus. »')]
    public function testRG273OperationAExclure(string $numero): void
    {
        $alpha = $this->alpha();

        foreach (['exclusion', 'reintegration'] as $action) {
            $this->exigerLeMessage('POST', '/ligne/'.$alpha->getId().'/operation/'.$numero.'/'.$action, '/ligne/'.$alpha->getId(), LigneController::OPERATION_SUPPRIMEE);
        }
    }

    #[DataProvider('numeros')]
    #[TestDox('RG-273 / RG-238 — Numéro d\'événement, de rattachement, d\'effet ou d\'actions reçues : « Cette saisie n\'est plus possible »')]
    public function testRG273Saisies(string $numero): void
    {
        $alpha = $this->alpha();
        $ligne = '/ligne/'.$alpha->getId();

        foreach ([
            ['GET', '/operation/'.$numero.'/effet'], ['POST', '/operation/'.$numero.'/effet'],
            ['GET', '/operation/'.$numero.'/actions-recues'], ['POST', '/operation/'.$numero.'/actions-recues'],
            ['POST', '/operation/'.$numero.'/traitement'], ['POST', '/operation/'.$numero.'/remise-a-traiter'],
            ['GET', '/rattachement/'.$numero], ['POST', '/rattachement/'.$numero],
            ['POST', '/effet/'.$numero.'/annulation'],
            ['POST', '/actions-recues/'.$numero.'/annulation'],
        ] as [$methode, $suite]) {
            $this->exigerLeMessage($methode, $ligne.$suite, $ligne, EffetTitresController::SAISIE_IMPOSSIBLE);
        }
    }

    #[DataProvider('numeros')]
    #[TestDox('RG-273 / RG-238 — Numéro de la saisie à modifier placé après le « ? » (`effet`, `reception`) : même réponse')]
    public function testRG273SaisieAModifier(string $numero): void
    {
        $alpha = $this->alpha();
        $regroupement = $this->evenement($alpha, '2025-03-03');
        $scission = $this->evenement($alpha, '2023-06-12', TypeOperation::Scission);
        $ligne = '/ligne/'.$alpha->getId();

        foreach ([[$regroupement, 'effet', 'effet'], [$scission, 'actions-recues', 'reception']] as [$evenement, $boite, $parametre]) {
            $adresse = $ligne.'/operation/'.self::id($evenement).'/'.$boite;
            // Sans le paramètre, la boîte s'ouvre : c'est bien le numéro qui est refusé.
            $this->client->request('GET', $adresse);
            self::assertResponseIsSuccessful();
            foreach (['GET', 'POST'] as $methode) {
                $this->exigerLeMessage($methode, $adresse.'?'.$parametre.'='.$numero, $ligne, EffetTitresController::SAISIE_IMPOSSIBLE);
            }
        }
    }

    #[DataProvider('numeros')]
    #[TestDox('RG-273 / RG-140 — Numéro d\'import à l\'ouverture de son panneau : page « Imports », « Cet import n\'existe plus. »')]
    public function testRG273PanneauDImport(string $numero): void
    {
        $this->exigerLeMessage('GET', '/imports/'.$numero, '/imports', ImportsController::IMPORT_INEXISTANT);
    }

    #[DataProvider('numeros')]
    #[TestDox('RG-273 / RG-35 — Numéro d\'import à la confirmation et à l\'envoi de la suppression : « Cet import a déjà été supprimé. », rien n\'est supprimé')]
    public function testRG273SuppressionDImport(string $numero): void
    {
        $this->alpha();

        foreach (['GET', 'POST'] as $methode) {
            $this->exigerLeMessage($methode, '/imports/'.$numero.'/suppression', '/imports', SuppressionImport::DEJA_SUPPRIME);
        }
        self::assertSame(1, $this->entityManager()->getRepository(Import::class)->count([]));
        self::assertSame(1, $this->nombreOperations());
    }

    #[TestDox('RG-273 — Numéro précédé de zéros : il désigne toujours le même élément')]
    public function testRG273ZerosEnTete(): void
    {
        $alpha = $this->alpha();

        $this->client->request('GET', \sprintf('/ligne/%020d', $alpha->getId()));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#panneau-titre', 'Alpha');
    }

    #[TestDox('RG-273 — Numéro qui n\'est pas un nombre : réponse inchangée')]
    public function testRG273NumeroNonNumerique(): void
    {
        $alpha = $this->alpha();

        $this->client->request('GET', '/ligne/abc');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/ligne/'.$alpha->getId().'/operation/1/effet?effet=abc');
        self::assertResponseStatusCodeSame(400);
    }

    /**
     * Demande une adresse, jeton valide compris, et vérifie la redirection et le message affiché à l'arrivée.
     */
    private function exigerLeMessage(string $methode, string $adresse, string $destination, string $message): void
    {
        $jetons = 'POST' === $methode ? [BoutonPanneauType::NOM => ['_token' => 'csrf-token'], 'suppression_import' => ['_token' => 'csrf-token']] : [];
        $this->client->request($methode, $adresse, $jetons, server: ['HTTP_SEC_FETCH_SITE' => 'same-origin']);

        self::assertResponseRedirects($destination, message: $methode.' '.$adresse);
        self::assertContains($message, self::messages($this->suivre()), $methode.' '.$adresse);
    }

    private static function id(Operation $operation): int
    {
        return $operation->getId() ?? throw new \LogicException('Opération non enregistrée.');
    }
}
