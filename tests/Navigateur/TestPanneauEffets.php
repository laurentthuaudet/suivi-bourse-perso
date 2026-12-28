<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;

/**
 * Outils des tests navigateur des saisies d'effets et de rattachements : deux lignes fictives, dont une avec un regroupement.
 */
abstract class TestPanneauEffets extends NavigateurTestCase
{
    protected const string ALPHA = 'FR0000000001';
    protected const string NV = 'NL0000000002';
    protected const string REGROUPEMENT = 'Regroupement d\'actions du 03/03/2025';

    protected function portefeuille(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'effets.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $alpha = F::ligne('Alpha', self::ALPHA, '10', '2026-12-01');
        $nv = F::ligne('Alpha NV', self::NV, '12', '2026-12-01');
        foreach ([
            $import,
            $alpha,
            $nv,
            F::achat($alpha, '2021-01-05', '1000', '-4000', $import),
            F::operation($alpha, TypeOperation::Regroupement, '2025-03-03', null, null, $import),
            F::achat($nv, '2024-01-02', '10', '-100', $import),
        ] as $entite) {
            $em->persist($entite);
        }
        $em->flush();
    }

    protected function idDeLaLigne(string $isin): int
    {
        return $this->entityManager()->getRepository(Ligne::class)->findOneBy(['isin' => $isin])?->getId() ?? throw new \LogicException('Ligne absente.');
    }

    protected function ouvrirLePanneau(string $isin, string $nom): void
    {
        $this->navigateur->request('GET', '/');
        $this->attendre(
            fn (): bool => true === $this->script('return typeof window.Turbo !== "undefined" && document.querySelector("dialog.panneau[data-controller=panneau]:not([data-secours])") !== null'),
            'Le panneau n\'est pas prêt.',
        );
        $this->cliquer('tr.ligne[data-isin="'.$isin.'"] td.instrument a');
        $this->attendre(fn (): bool => $this->panneauOuvert() && $nom === $this->texte('#panneau-titre'), 'Le panneau ne s\'est pas ouvert.');
    }

    protected function bouton(string $nomAccessible): string
    {
        return 'dialog.panneau button[aria-label="'.$nomAccessible.'"]';
    }

    protected function panneauOuvert(): bool
    {
        return true === $this->script('return document.querySelector("dialog.panneau")?.open === true');
    }

    protected function texte(string $selecteur): string
    {
        $texte = $this->script(\sprintf('return document.querySelector(%s)?.textContent ?? ""', json_encode($selecteur, \JSON_THROW_ON_ERROR)));

        return \is_string($texte) ? trim((string) preg_replace('/\s+/u', ' ', $texte)) : '';
    }

    protected function attendreMessageDuPanneau(string $message): void
    {
        $this->attendre(fn (): bool => $message === $this->texte('#messages-panneau'), 'Message « '.$message.' » absent du panneau.');
    }
}
