<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cours\DivisionPubliee;
use App\Cours\EtatHistorique;
use App\Entity\Ligne;
use App\Repository\CoursLigneRepository;
use App\Repository\EtatHistoriqueLigneRepository;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * La frise et le message de l'accueil face à une émission publiée comme une division (RG-269, RG-249), données inventées.
 */
final class ActionsGratuitesCoursTest extends TestActionsGratuites
{
    private const string MOTIF = 'Gamma : division du 08/06/2023 absente de vos opérations';
    private const string SECONDE = 'Émission d\'actions gratuites du 14/06/2023';

    #[TestDox('RG-269 / RG-249 — Saisie sur la seconde ligne, division publiée 4 jours avant l\'événement : motif de l\'accueil et message de la frise disparaissent')]
    public function testRG269LeMotifDisparaitApresLaSaisie(): void
    {
        $gamma = $this->publiee('2.13');
        $this->cliquer($this->panneau($gamma), 'Marquer comme traité : '.self::EMISSION);
        $this->cliquer($this->panneau($gamma), 'Marquer comme traité : '.self::SECONDE);
        self::assertStringContainsString(self::MOTIF, $this->liste()->filter('#lignes-a-corriger')->text());
        self::assertStringContainsString('Division d\'actions du 08/06/2023', $this->panneau($gamma)->filter('#frise-division-non-suivie')->text());

        $page = $this->envoyer($this->boite($gamma, 'Saisir les actions reçues : '.self::SECONDE), ['nombre' => '90']);

        self::assertCount(0, $page->filter('#frise-division-non-suivie, #frise-valeur-ligne-absente'));
        self::assertCount(0, $this->liste()->filter('#lignes-a-corriger'));
    }

    #[TestDox('RG-269 / RG-249 — Événement en attente : la frise signale la division, pas l\'accueil')]
    public function testRG269EvenementEnAttente(): void
    {
        $gamma = $this->publiee('2.13');

        self::assertCount(1, $this->panneau($gamma)->filter('#frise-division-non-suivie'));
        self::assertStringNotContainsString('absente de vos opérations', $this->liste()->filter('#lignes-a-corriger')->text());
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function nombresSaisis(): iterable
    {
        yield 'concordant' => ['90', true];
        yield 'erreur de saisie' => ['9', false];
    }

    #[DataProvider('nombresSaisis')]
    #[TestDox('RG-269 / RG-189 / RG-249 — Frise et accueil donnent le même résultat')]
    public function testRG269MemeResultat(string $nombre, bool $concorde): void
    {
        $gamma = $this->publiee('2.13');
        $this->cliquer($this->panneau($gamma), 'Marquer comme traité : '.self::EMISSION);

        $this->envoyer($this->boite($gamma, 'Saisir les actions reçues : '.self::SECONDE), ['nombre' => $nombre]);

        self::assertCount($concorde ? 0 : 1, $this->panneau($gamma)->filter('#frise-division-non-suivie'));
        self::assertCount($concorde ? 0 : 1, $this->liste()->filter('#lignes-a-corriger'));
    }

    /**
     * 80 Gamma, une émission en deux lignes (12/06 et 14/06/2023) et une division publiée le 08/06/2023.
     */
    private function publiee(string $ratio): Ligne
    {
        $gamma = $this->detenteur();
        $this->emission($gamma);
        $this->emission($gamma, '2023-06-14', '4.10');
        $id = $gamma->getId() ?? throw new \LogicException('Ligne non enregistrée.');
        static::getContainer()->get(CoursLigneRepository::class)->completer(
            $id,
            array_map(F::nombre(...), ['2022-01-03' => '20', '2023-06-12' => '10', '2026-12-01' => '18']),
            [new DivisionPubliee('2023-06-08', F::nombre($ratio), F::nombre('1'))],
        );
        static::getContainer()->get(EtatHistoriqueLigneRepository::class)->ecrire($id, new EtatHistorique('EUR'));

        return $gamma;
    }
}
