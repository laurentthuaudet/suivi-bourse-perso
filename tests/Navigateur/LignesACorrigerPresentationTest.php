<?php

declare(strict_types=1);

namespace App\Tests\Navigateur;

use App\Entity\Import;
use App\Enum\TypeImport;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Présentation du message des lignes à corriger et des chiffres clés, à 360 et 1280 pixels, dans les deux thèmes (RG-67, RG-68).
 */
final class LignesACorrigerPresentationTest extends NavigateurTestCase
{
    protected function tearDown(): void
    {
        $this->cdp('Emulation.setEmulatedMedia', ['features' => []]);
        parent::tearDown();
    }

    #[TestDox('RG-67 / RG-250 / RG-61 — Nom long et plusieurs motifs : retour à la ligne, sans défilement horizontal ; message, bouton et « Argent net engagé » lisibles (RG-68)')]
    #[DataProvider('ecrans')]
    public function testRG67MessageEtChiffres(int $largeur, string $theme): void
    {
        $this->portefeuille();
        $this->theme($theme);
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => $largeur, 'height' => 900, 'deviceScaleFactor' => 1, 'mobile' => false]);

        $this->navigateur->request('GET', '/');

        self::assertFalse($this->script('return document.documentElement.scrollWidth > document.documentElement.clientWidth'), 'La page ne défile pas horizontalement.');
        self::assertTrue($this->script(<<<'JS'
            const dedans = (e) => { const r = e.getBoundingClientRect(); return r.left >= 0 && r.right <= document.documentElement.clientWidth && e.scrollWidth <= e.clientWidth; };
            return [...document.querySelectorAll('#lignes-a-corriger, #chiffres-cles .chiffre')].every(dedans);
            JS), 'Le message et les chiffres tiennent dans la fenêtre.');
        self::assertSame(7, $this->script('return document.querySelectorAll("#chiffres-cles .chiffre").length'));
        self::assertSame([], $this->contrastesInsuffisants(['#lignes-a-corriger p', '#lignes-a-corriger li', '#lignes-a-corriger li a', '#lignes-a-corriger button']));
        self::assertSame([], $this->contrastesInsuffisantsAuSurvol(['#lignes-a-corriger li a', '#lignes-a-corriger button']));
        $capture = getenv('CAPTURES');
        if (false !== $capture) {
            $this->navigateur->takeScreenshot(\sprintf('%s/a-corriger-%d-%s.png', $capture, $largeur, $theme));
        }
    }

    #[TestDox('RG-67 / RG-246 / RG-270 / RG-271 / RG-272 — Les deux motifs datés à 360 pixels : retour à la ligne, sans défilement horizontal, au message et au panneau')]
    public function testRG67MotifsDatesA360Pixels(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'presentation.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $em->persist($ligne);
        $em->persist(F::vente($ligne, '2023-06-12', '10', '0', $import));
        $em->persist(F::achat($ligne, '2023-07-03', '25', '-100', $import));
        $em->flush();
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => 360, 'height' => 900, 'deviceScaleFactor' => 1, 'mobile' => false]);

        $liste = $this->navigateur->request('GET', '/');

        self::assertStringContainsString('vente à 0,00 € du 12/06/2023 sans achat équivalent ; plus d\'actions vendues que détenues le 12/06/2023', $liste->filter('#lignes-a-corriger li')->text());
        self::assertFalse($this->script('return document.documentElement.scrollWidth > document.documentElement.clientWidth'), 'La page ne défile pas horizontalement.');

        $this->navigateur->request('GET', '/ligne/'.$ligne->getId());
        $this->navigateur->waitForVisibility('#vente-sans-achat');

        self::assertTrue($this->script(<<<'JS'
            const e = document.querySelector('#vente-sans-achat');
            const r = e.getBoundingClientRect();
            return r.left >= 0 && r.right <= document.documentElement.clientWidth && e.scrollWidth <= e.clientWidth;
            JS), 'L\'explication tient dans la fenêtre.');
    }

    #[TestDox('RG-67 / RG-246 — C2 : le « ; » qui sépare deux motifs ne commence jamais une ligne, quelle que soit la largeur ; texte inchangé, sans défilement à 360 pixels')]
    public function testRG246PointVirguleColleAuMotif(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'presentation.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $em->persist($ligne);
        $em->persist(F::vente($ligne, '2023-06-12', '10', '0', $import));
        $em->flush();
        $this->cdp('Emulation.setDeviceMetricsOverride', ['width' => 360, 'height' => 900, 'deviceScaleFactor' => 1, 'mobile' => false]);

        $liste = $this->navigateur->request('GET', '/');

        self::assertSame('Alpha : vente à 0,00 € du 12/06/2023 sans achat équivalent ; plus d\'actions vendues que détenues', $liste->filter('#lignes-a-corriger li')->text());
        self::assertFalse($this->script('return document.documentElement.scrollWidth > document.documentElement.clientWidth'), 'La page ne défile pas horizontalement.');
        // Toutes les largeurs d'entrée, pixel par pixel : le « ; » reste sur la ligne du dernier caractère du motif qui le précède.
        self::assertSame([], $this->script(<<<'JS'
            const li = document.querySelector('#lignes-a-corriger li');
            const coupures = [];
            for (let largeur = 120; largeur <= li.clientWidth; largeur += 1) {
                li.style.width = largeur + 'px';
                const caracteres = [];
                const marcheur = document.createTreeWalker(li, NodeFilter.SHOW_TEXT);
                for (let noeud = marcheur.nextNode(); noeud; noeud = marcheur.nextNode()) {
                    for (const trouve of noeud.textContent.matchAll(/\S/g)) {
                        const plage = document.createRange();
                        plage.setStart(noeud, trouve.index);
                        plage.setEnd(noeud, trouve.index + 1);
                        caracteres.push({ texte: trouve[0], haut: plage.getClientRects()[0].top });
                    }
                }
                caracteres.forEach((c, i) => { if (c.texte === ';' && Math.abs(c.haut - caracteres[i - 1].haut) > 2) { coupures.push(largeur); } });
            }
            li.style.width = '';
            return coupures;
            JS), 'Largeurs, en pixels, où le « ; » commence une ligne.');
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function ecrans(): iterable
    {
        yield '360 px, thème clair' => [360, 'light'];
        yield '360 px, thème sombre' => [360, 'dark'];
        yield '1280 px, thème clair' => [1280, 'light'];
        yield '1280 px, thème sombre' => [1280, 'dark'];
    }

    /**
     * Sept lignes à corriger : un nom de 255 caractères sans espace, une ligne à deux motifs, cinq autres.
     */
    private function portefeuille(): void
    {
        $em = $this->entityManager();
        $import = new Import(TypeImport::Operations, 'presentation.xlsx', new \DateTimeImmutable('2026-01-01 10:00:00'));
        $em->persist($import);
        $noms = ['A'.str_repeat('a', 254), 'Alpha', 'Beta', 'Delta', 'Epsilon', 'Gamma', 'Zeta'];
        foreach ($noms as $i => $nom) {
            $ligne = F::ligne($nom, \sprintf('FR%010d', 200 + $i));
            $em->persist($ligne);
            $em->persist(F::achat($ligne, '2023-01-10', '5', '-500', $import));
            if ($i < 2) {
                $em->persist(F::division($ligne, '2024-06-10', null, $import));
            }
        }
        $em->flush();
    }
}
