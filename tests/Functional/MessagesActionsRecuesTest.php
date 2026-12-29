<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\TestDox;

/**
 * Lignes à corriger et mentions sous le nom, avant et après la saisie des actions reçues puis son annulation, données fictives.
 */
final class MessagesActionsRecuesTest extends TestActionsRecues
{
    #[TestDox('RG-223 / RG-252 — Événement non pris en compte et « plus d\'actions vendues que détenues » : disparus avec la saisie, revenus avec l\'annulation')]
    public function testRG252LignesACorriger(): void
    {
        $gamma = $this->gamma();
        $delta = $this->delta();
        $this->scission($gamma);
        $this->vente($delta);
        $avant = ['Delta : plus d\'actions vendues que détenues', 'Gamma : 1 événement de titres non pris en compte'];
        self::assertSame($avant, $this->aCorriger());
        self::assertStringContainsString('1 événement de titres non pris en compte', self::cellule($this->liste(), self::GAMMA, 'instrument'));

        $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => $this->idDe($delta), 'nombre' => '12']);

        self::assertSame([], $this->aCorriger());
        self::assertStringNotContainsString('événement', self::cellule($this->liste(), self::GAMMA, 'instrument'));

        $this->cliquer($this->panneau($gamma), self::ANNULER);

        self::assertSame($avant, $this->aCorriger());
    }

    #[TestDox('RG-254 / RG-246 — Titre créé sans cours : « aucun cours connu » jusqu\'à l\'annulation')]
    public function testRG254AucunCoursConnu(): void
    {
        $gamma = $this->gamma();
        $this->scission($gamma);

        $this->envoyer($this->boite($gamma, self::SAISIR), ['titre' => '0', 'nom' => 'Delta', 'isin' => self::DELTA, 'nombre' => '12']);
        self::assertSame(['Delta : aucun cours connu'], $this->aCorriger());

        $this->cliquer($this->panneau($gamma), self::ANNULER);

        self::assertSame(['Gamma : 1 événement de titres non pris en compte'], $this->aCorriger());
    }

    /**
     * @return list<string>
     */
    private function aCorriger(): array
    {
        $entrees = self::textes($this->liste(), '#lignes-a-corriger li');
        sort($entrees);

        return $entrees;
    }
}
