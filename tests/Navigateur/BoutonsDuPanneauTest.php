<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\EffetTitres;
use App\Entity\Import;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Place des boutons de la colonne « Calcul » et de « Tout réintégrer » dans le panneau, avec des noms longs (RG-67), dans un vrai Chrome.
 */
final class BoutonsDuPanneauTest extends NavigateurTestCase
{
    #[TestDox('RG-67 / RG-224 — Noms longs : boutons entiers, alignés et espacés ; ni la page ni le panneau ne débordent')]
    #[TestWith([1280])]
    #[TestWith([360])]
    public function testRG67BoutonsAvecDesNomsLongs(int $largeur): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'noms-longs.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $ancien = F::ligne('Compagnie Imaginaire des Établissements Réunis du Littoral Atlantique', 'FR0000000001');
        $nouveau = F::ligne('Société Internationale Imaginaire de Participations Industrielles et Financières', 'NL0000000002');
        $achat = F::achat($ancien, '2021-01-05', '1000', '-12345.00', $import);
        $regroupement = F::operation($ancien, TypeOperation::Regroupement, '2025-03-03', null, '-3.20', $import);
        $fusion = F::operation($nouveau, TypeOperation::Fusion, '2025-06-12', null, null, $import);
        foreach ([$import, $ancien, $nouveau, $achat, $regroupement, $fusion, F::exclue(F::achat($nouveau, '2024-01-02', '1', '-10', $import)), F::exclue(F::achat($nouveau, '2024-01-03', '1', '-10', $import))] as $entite) {
            $em->persist($entite);
        }
        $em->persist(EffetTitres::deLEvenement($regroupement, $nouveau, F::nombre('1000'), F::nombre('1000')));
        $em->flush();
        $this->redimensionner($largeur);

        $this->navigateur->request('GET', '/ligne/'.$nouveau->getId());
        $this->attendre(fn (): bool => true === $this->script('return document.querySelector("dialog.panneau")?.open === true'), 'Le panneau ne s\'est pas ouvert.');

        $mesures = $this->script(<<<'JS'
            const panneau = document.querySelector('dialog.panneau');
            const cadre = document.querySelector('#historique').closest('.tableau-defilant');
            const boutons = [...document.querySelectorAll('#historique td.calcul button')];
            const defauts = [];
            for (const cellule of document.querySelectorAll('#historique td.calcul')) {
                const rectangles = [...cellule.querySelectorAll('button')].map((b) => b.getBoundingClientRect());
                for (let i = 1; i < rectangles.length; i++) {
                    if (Math.abs(rectangles[i].left - rectangles[0].left) > .5) { defauts.push('non alignés'); }
                    if (rectangles[i].top - rectangles[i - 1].bottom < 4) { defauts.push('collés'); }
                }
            }
            for (const bouton of boutons) {
                bouton.scrollIntoView({block: 'nearest', inline: 'nearest'});
                const r = bouton.getBoundingClientRect();
                const c = cadre.getBoundingClientRect();
                if (r.left < c.left - .5 || r.right > c.right + .5 || bouton.scrollWidth > bouton.clientWidth) { defauts.push('coupé : ' + bouton.textContent.trim()); }
            }
            cadre.scrollLeft = 0;
            const toutReintegrer = document.querySelector('button.tout-reintegrer').getBoundingClientRect();
            return {
                nombre: boutons.length,
                defauts,
                cadreDefile: cadre.scrollWidth > cadre.clientWidth,
                panneauDefile: panneau.scrollWidth > panneau.clientWidth,
                pageDefile: document.documentElement.scrollWidth > document.documentElement.clientWidth,
                ecartSousToutReintegrer: cadre.getBoundingClientRect().top - toutReintegrer.bottom,
            };
            JS);

        self::assertIsArray($mesures);
        // Modifier, annuler, saisir, marquer, exclure, deux fois « Réintégrer » et « Exclure » de l'achat.
        self::assertSame(8, $mesures['nombre']);
        self::assertSame([], $mesures['defauts']);
        self::assertFalse($mesures['panneauDefile'], 'Le panneau déborde.');
        self::assertFalse($mesures['pageDefile'], 'La page déborde.');
        self::assertGreaterThanOrEqual(8, $mesures['ecartSousToutReintegrer']);
        // En grand écran, les boutons se voient sans faire défiler le tableau ; sur 360 pixels, il défile dans son cadre (RG-67).
        if (1280 === $largeur) {
            self::assertFalse($mesures['cadreDefile'], 'Le tableau doit tenir dans son cadre.');
        }
    }
}
