<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Portefeuille\Commun\Jours;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Point d'une réception sur la frise du titre reçu (RG-261), dans un vrai Chrome.
 */
final class ActionsRecuesFriseTest extends TestActionsRecuesNavigateur
{
    /** Pointeur placé sur le point d'un jour ; réponse : les lignes de l'infobulle, ou null si elle est fermée. */
    private const string SURVOL = <<<'JS'
        const terminer = arguments[arguments.length - 1];
        import('chart.js').then(({ Chart }) => {
            const toile = document.querySelector('#frise canvas');
            const graphique = Chart.getChart(toile);
            if (!graphique) { terminer(null); return; }
            const boite = toile.getBoundingClientRect();
            toile.dispatchEvent(new PointerEvent('pointermove', { clientX: graphique.scales.x.getPixelForValue(__JOUR__) + boite.left, clientY: graphique.scales.yOps.getPixelForValue(0) + boite.top, pointerType: 'mouse', bubbles: true }));
            const infobulle = document.getElementById('frise-infobulle');
            terminer(infobulle.hidden ? null : [...infobulle.children].map((p) => p.textContent));
        }).catch((e) => terminer('erreur : ' + e));
        JS;

    #[TestDox('RG-261 — Survol du point de réception : « 12/06/2023 » puis « 12 actions reçues de Gamma » (scénario « Frise du titre reçu »)')]
    public function testRG261Infobulle(): void
    {
        $this->reduireLesAnimations();
        $this->scission(saisies: true, vendues: true);
        $this->ouvrirLePanneau(self::DELTA, 'Delta');
        $survol = str_replace('__JOUR__', (string) Jours::numero(new \DateTimeImmutable('2023-06-12')), self::SURVOL);

        $lignes = null;
        $this->attendre(function () use ($survol, &$lignes): bool {
            $lignes = $this->pilote()->executeAsyncScript($survol);

            return null !== $lignes;
        }, 'Aucune infobulle sur le point de réception.');

        self::assertSame(['12/06/2023', '12 actions reçues de Gamma'], $lignes);
    }
}
