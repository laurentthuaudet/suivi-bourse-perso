<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use PHPUnit\Framework\Attributes\TestDox;

/**
 * Panneaux du titre reçu et du titre d'origine (RG-258, RG-260, RG-264), dans un vrai Chrome.
 */
final class ActionsRecuesPanneauTest extends TestActionsRecuesNavigateur
{
    #[TestDox('RG-258 / RG-260 / RG-264 — Panneau du titre reçu, puis annulation sans rechargement depuis le titre d\'origine : ligne supprimée et annoncée')]
    public function testRG258AnnulationSansRechargement(): void
    {
        $this->scission(saisies: true);
        $this->ouvrirLePanneau(self::DELTA, 'Delta');

        self::assertSame('12 actions reçues de Gamma · '.self::GAMMA.' le 12/06/2023', $this->texte('#actions-recues .reception'));
        self::assertSame('Aucune opération importée pour cette ligne.', $this->texte('#operations .vide-section'));

        $this->ouvrirLePanneau(self::GAMMA, 'Gamma');
        $this->script('window.__memePage = true');
        $this->cliquer($this->bouton('Annuler les actions reçues : '.self::SCISSION));

        $this->attendreMessageDuPanneau('Actions reçues annulées. Ligne supprimée, faute d\'opération : Delta.');
        $this->attendre(fn (): bool => true === $this->script('return null === document.querySelector(\'tr.ligne[data-isin="'.self::DELTA.'"]\')'), 'La ligne Delta est encore dans la liste.');
        self::assertTrue($this->panneauOuvert());
        self::assertTrue($this->script('return window.__memePage === true'), 'La page a été rechargée.');
    }
}
