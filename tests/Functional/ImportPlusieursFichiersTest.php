<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Form\PageExpiree;
use App\Import\FichierEnvoye;
use App\Import\ImportOperations;
use App\Import\ImportRefuse;
use App\Portefeuille\EcritureOperations;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\JeuDEssai as Jeu;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Lock\LockFactory;

/**
 * Import de plusieurs fichiers d'un coup : RG-22, RG-44, RG-46, RG-51, RG-52, RG-53, RG-55, RG-56, RG-57, RG-58.
 */
final class ImportPlusieursFichiersTest extends TestFonctionnel
{
    private const string PAGE_EXPIREE = PageExpiree::MESSAGE;

    // RG-51 — Plusieurs fichiers

    #[TestDox('RG-51 — Un fichier de chaque export : deux imports distincts, chacun avec son export, ses nombres et un bouton « Supprimer » (scénario)')]
    public function testRG51UnFichierDeChaqueExport(): void
    {
        $crawler = $this->importerPlusieurs([
            self::fichier(Classeur::operations(Jeu::operations()), 'operations.xlsx'),
            self::fichier(Classeur::titres(self::troisTitres()), 'titres.xlsx'),
        ]);

        self::assertSame(['2 fichiers importés : 12 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));

        $imports = $this->client->request('GET', '/imports');
        $lignes = $imports->filter('tr.import')->each(static fn (Crawler $tr): array => [
            $tr->filter('td.fichier')->text(),
            $tr->filter('td.export')->text(),
            $tr->filter('td.importees')->text(),
            $tr->filter('td.ignorees')->text(),
            $tr->filter('button.supprimer')->text(),
        ]);
        $attendu = [
            ['operations.xlsx', 'Opérations', '9', '0', 'Supprimer'],
            ['titres.xlsx', 'Opérations sur titres', '3', '0', 'Supprimer'],
        ];
        // Du plus récent au plus ancien (RG-30) : le dernier traité d'abord.
        self::assertEqualsCanonicalizing($attendu, $lignes);
        self::assertSame(12, $this->nombreOperations());
    }

    #[TestDox('RG-51 — Les deux exports mélangés dans un même envoi : tous importés')]
    public function testRG51ExportsMelanges(): void
    {
        $crawler = $this->importerPlusieurs([
            self::fichier(Classeur::titres(self::troisTitres())),
            self::fichier(Classeur::operations(Jeu::operations())),
        ]);

        self::assertSame(['2 fichiers importés : 12 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(12, $this->nombreOperations());
    }

    #[TestDox('RG-51 — Deux fichiers de même nom : deux imports distincts')]
    public function testRG51MemeNom(): void
    {
        $this->importerPlusieurs([
            self::fichier(self::fichierUnique(1), 'export.xlsx'),
            self::fichier(self::fichierUnique(2), 'export.xlsx'),
        ]);

        $noms = $this->client->request('GET', '/imports')->filter('tr.import td.fichier')->each(static fn (Crawler $c): string => $c->text());
        self::assertSame(['export.xlsx', 'export.xlsx'], $noms);
        self::assertSame(2, $this->nombreOperations());
    }

    #[TestDox('RG-51 — Chaque import d\'un envoi est supprimable séparément (RG-32)')]
    public function testRG51SuppressionSeparee(): void
    {
        $this->importerPlusieurs([
            self::fichier(Classeur::operations(Jeu::operations()), 'operations.xlsx'),
            self::fichier(Classeur::titres(self::troisTitres()), 'titres.xlsx'),
        ]);

        $titres = $this->entityManager()->getRepository(Import::class)->findOneBy(['nomFichier' => 'titres.xlsx']);
        self::assertNotNull($titres);
        $this->supprimerImport($titres);

        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-51 — Un seul fichier choisi : mêmes contrôles, messages et effets qu\'avant, sans nom de fichier dans les messages')]
    public function testRG51UnSeulFichier(): void
    {
        $refus = $this->importerPlusieurs([self::fichier(Classeur::fichierBrut("ID;Date\n", '.csv'), 'export.csv')]);
        self::assertSame([ImportRefuse::FICHIER_NON_RECONNU], self::messages($refus));

        $succes = $this->importerPlusieurs([self::fichier(Classeur::operations(Jeu::operations()), 'export.xlsx')]);
        self::assertSame(['9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($succes));
    }

    // RG-22 — Aucun fichier

    #[TestDox('RG-22 — Aucun fichier choisi : « Choisissez un fichier à importer. », rien n\'est importé')]
    public function testRG22AucunFichier(): void
    {
        $crawler = $this->importerPlusieurs([]);

        self::assertSame(['Choisissez un fichier à importer.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-22 — Envoi de 8 Mo au plus sans aucun champ du formulaire : « Choisissez un fichier à importer. », rien n\'est importé')]
    public function testRG22EnvoiSansChamp(): void
    {
        $crawler = $this->client->request('POST', '/import', [], [], ['CONTENT_LENGTH' => 5 * 1024 * 1024]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['Choisissez un fichier à importer.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    // RG-52 — Un fichier refusé : aucun fichier importé

    /**
     * @return iterable<string, array{int}>
     */
    public static function positionsDuFichierRefuse(): iterable
    {
        yield 'RG-52 — refusé en premier' => [0];
        yield 'RG-52 — refusé au milieu' => [1];
        yield 'RG-52 — refusé en dernier' => [2];
    }

    #[DataProvider('positionsDuFichierRefuse')]
    #[TestDox('RG-52 — Un fichier refusé en premier, au milieu ou en dernier : aucune opération, aucune ligne, aucun import ; noms et symboles inchangés (scénario)')]
    public function testRG52FichierRefuse(int $position): void
    {
        $this->importer(Classeur::operations([self::achat('P1', '10/01/2021', 'Nom d\'origine', 'ORI:xpar')]));
        $operations = $this->nombreOperations();
        $imports = $this->entityManager()->getRepository(Import::class)->count([]);

        $fichiers = [
            self::fichier(Classeur::operations([self::achat('V1', '10/01/2024', 'Nom nouveau', 'NOU:xpar')]), 'valide1.xlsx'),
            self::fichier(Classeur::operations([Classeur::operation('V2', '10/01/2025', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 1, '10.00 EUR', -10)]), 'valide2.xlsx'),
        ];
        array_splice($fichiers, $position, 0, [self::fichier(Classeur::operations([self::achat('X1', '10/01/2022', 'Refusé', 'REF:xpar'), Classeur::operation('X2', '10/01/2022', 'Refusé', 'REF:xpar', Jeu::SANOFI, 'EUR', 'Coupon', 1, '10.00 EUR', 10)]), 'refuse.xlsx')]);

        $crawler = $this->importerPlusieurs($fichiers);

        self::assertSame([
            '« refuse.xlsx » — Import refusé : ligne 3 du fichier, type d\'opération « Coupon » inconnu. Aucune opération n\'a été importée.',
            'Aucun des 3 fichiers choisis n\'a été importé.',
        ], self::messages($crawler));
        $this->entityManager()->clear();
        self::assertSame($operations, $this->nombreOperations());
        self::assertSame($imports, $this->entityManager()->getRepository(Import::class)->count([]));
        self::assertSame(1, $this->entityManager()->getRepository(Ligne::class)->count([]));
        self::assertSame(['Nom d\'origine', 'ORI:xpar'], [$this->ligne(Jeu::SANOFI)->instrument, $this->ligne(Jeu::SANOFI)->symbole]);
    }

    #[TestDox('RG-52 / RG-53 — Un fichier abîmé parmi deux : son message sous son nom, aucun fichier importé (RG-02)')]
    public function testRG52RG53FichierAbime(): void
    {
        $abime = Classeur::sommeFaussee(self::fichierUnique(2), 'xl/worksheets/sheet1.xml');

        $crawler = $this->importerPlusieurs([
            self::fichier(self::fichierUnique(1), 'valide.xlsx'),
            self::fichier($abime, 'abime.xlsx'),
        ]);

        self::assertSame([
            '« abime.xlsx » — '.ImportRefuse::FICHIER_NON_RECONNU,
            'Aucun des 2 fichiers choisis n\'a été importé.',
        ], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
        self::assertSame(0, $this->entityManager()->getRepository(Import::class)->count([]));
    }

    #[TestDox('RG-52, RG-07 — Taux de change indisponible pour un seul fichier : aucun fichier importé')]
    public function testRG52TauxIndisponible(): void
    {
        $transfert = Classeur::operation('T1', '07/03/2026', 'NVIDIA Corp.', 'NVDA:xnas', Jeu::NVIDIA, 'USD', 'Transfert entrant', 10, '100.00 USD', '-');

        $crawler = $this->importerPlusieurs([
            self::fichier(self::fichierUnique(1), 'valide.xlsx'),
            self::fichier(Classeur::operations([$transfert]), 'transfert.xlsx'),
        ]);

        self::assertSame([
            '« transfert.xlsx » — Import refusé : ligne 2 du fichier, taux de change USD du 07/03/2026 indisponible. Aucune opération n\'a été importée.',
            'Aucun des 2 fichiers choisis n\'a été importé.',
        ], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-07, RG-52 — Transferts de plusieurs devises, dates et fichiers : une seule demande de taux pour l\'envoi, une fois par devise et date ; montants inchangés')]
    public function testRG07UneSeuleDemandeDeTauxPourLEnvoi(): void
    {
        TauxChangeEnMemoire::publier('USD', '2026-03-05', '1.25');
        TauxChangeEnMemoire::publier('USD', '2026-03-06', '1.60');
        TauxChangeEnMemoire::publier('GBP', '2026-03-06', '0.80');

        $this->importerPlusieurs([
            self::fichier(Classeur::operations([
                self::transfert('T1', '05/03/2026', 'USD'),
                self::transfert('T2', '05/03/2026', 'USD'),
                self::transfert('T3', '07/03/2026', 'USD'),
            ]), 'a.xlsx'),
            self::fichier(Classeur::operations([
                self::transfert('T4', '06/03/2026', 'GBP'),
                self::transfert('T5', '05/03/2026', 'USD'),
                self::transfert('T6', '06/03/2026', 'EUR'),
            ]), 'b.xlsx'),
        ]);

        self::assertSame([3], TauxChangeEnMemoire::appels());
        self::assertEqualsCanonicalizing(['USD 2026-03-05', 'USD 2026-03-07', 'GBP 2026-03-06'], TauxChangeEnMemoire::demandes());
        $montants = [];
        foreach ($this->operations(Jeu::NVIDIA) as $operation) {
            $montants[] = [$operation->idCourtier, $operation->montantEur()?->value, $operation->tauxChange()?->value];
        }
        self::assertEqualsCanonicalizing([
            ['T1', '-800.00', '1.25000000'],
            ['T2', '-800.00', '1.25000000'],
            ['T3', '-625.00', '1.60000000'],
            ['T4', '-1250.00', '0.80000000'],
            ['T5', '-800.00', '1.25000000'],
            ['T6', '-1000.00', null],
        ], $montants);
    }

    #[TestDox('RG-07 — Aucun transfert en devise dans l\'envoi : aucune demande de taux')]
    public function testRG07AucunTransfertEnDeviseAucuneDemande(): void
    {
        $this->importerPlusieurs([
            self::fichier(self::fichierUnique(1), 'a.xlsx'),
            self::fichier(Classeur::operations([self::transfert('T1', '06/03/2026', 'EUR')]), 'b.xlsx'),
        ]);

        self::assertSame([], TauxChangeEnMemoire::appels());
        self::assertSame(2, $this->nombreOperations());
    }

    #[TestDox('RG-07, RG-52, RG-53 — Taux manquants parmi d\'autres : première ligne fautive de chaque fichier, refus réunis dans l\'ordre reçu avec ceux des fichiers illisibles, taux demandés quand même, rien d\'importé')]
    public function testRG53TauxManquantsParmiDAutresRefus(): void
    {
        TauxChangeEnMemoire::publier('USD', '2026-03-05', '1.25');

        $crawler = $this->importerPlusieurs([
            self::fichier(Classeur::operations([
                self::transfert('T1', '05/03/2026', 'USD'),
                self::transfert('T2', '05/03/2026', 'GBP'),
                self::transfert('T3', '02/03/2026', 'USD'),
            ]), '1-taux.xlsx'),
            self::fichier(Classeur::operations([Classeur::operation('C1', '10/01/2022', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Coupon', 1, '10.00 EUR', 10)]), '2-type.xlsx'),
            self::fichier(self::fichierUnique(1), '3-valide.xlsx'),
            self::fichier(Classeur::operations([
                self::transfert('T4', '02/03/2026', 'USD'),
                self::transfert('T5', '05/03/2026', 'GBP'),
            ]), '4-taux.xlsx'),
        ]);

        self::assertSame([
            '« 1-taux.xlsx » — Import refusé : ligne 3 du fichier, taux de change GBP du 05/03/2026 indisponible. Aucune opération n\'a été importée.',
            '« 2-type.xlsx » — Import refusé : ligne 2 du fichier, type d\'opération « Coupon » inconnu. Aucune opération n\'a été importée.',
            '« 4-taux.xlsx » — Import refusé : ligne 2 du fichier, taux de change USD du 02/03/2026 indisponible. Aucune opération n\'a été importée.',
            'Aucun des 4 fichiers choisis n\'a été importé.',
        ], self::messages($crawler));
        self::assertSame([3], TauxChangeEnMemoire::appels());
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-52, RG-50 — Erreur interne pendant l\'enregistrement d\'un des fichiers : aucun fichier importé')]
    public function testRG52ErreurInterne(): void
    {
        $this->entityManager()->getEventManager()->addEventListener(Events::preUpdate, new class {
            public function preUpdate(PreUpdateEventArgs $args): void
            {
                if ($args->getObject() instanceof Import && 'second.xlsx' === $args->getObject()->nomFichier) {
                    throw new \RuntimeException('Incident simulé.');
                }
            }
        });

        try {
            $this->service()->importer([
                new FichierEnvoye(self::fichierUnique(1), 'premier.xlsx'),
                new FichierEnvoye(self::fichierUnique(2, 2022), 'second.xlsx'),
            ]);
            self::fail('L\'incident devait remonter.');
        } catch (\RuntimeException $incident) {
            self::assertSame('Incident simulé.', $incident->getMessage());
        }

        static::getContainer()->get('doctrine')->resetManager();
        self::assertSame(0, $this->nombreOperations());
        self::assertSame(0, $this->entityManager()->getRepository(Import::class)->count([]));
        self::assertSame(0, $this->entityManager()->getRepository(Ligne::class)->count([]));
    }

    #[TestDox('RG-52 — Un autre import ou une suppression lancé au même moment : le verrou est tenu pendant la lecture')]
    public function testRG52VerrouPendantLaLecture(): void
    {
        $verrouTenu = [];
        TauxChangeEnMemoire::publier('USD', '2026-03-06', '1.11111111');
        TauxChangeEnMemoire::espionner(static function () use (&$verrouTenu): void {
            $autre = static::getContainer()->get(LockFactory::class)->createLock(EcritureOperations::VERROU);
            $verrouTenu[] = !$autre->acquire(false);
        });
        $transfert = Classeur::operation('T1', '07/03/2026', 'NVIDIA Corp.', 'NVDA:xnas', Jeu::NVIDIA, 'USD', 'Transfert entrant', 10, '100.00 USD', '-');

        $this->service()->importer([new FichierEnvoye(Classeur::operations([$transfert]), 'a.xlsx'), new FichierEnvoye(self::fichierUnique(1), 'b.xlsx')]);

        self::assertSame([true], $verrouTenu);
    }

    #[TestDox('RG-52 — Un autre import ou une suppression lancé au même moment : le verrou est tenu pendant toute l\'écriture, jusqu\'au dernier enregistrement (jamais entre deux fichiers)')]
    public function testRG52VerrouPendantLEcriture(): void
    {
        /** @var \ArrayObject<int, string> $observations */
        $observations = new \ArrayObject();
        $facteur = static::getContainer()->get(LockFactory::class);
        $ecouteur = new class($facteur, $observations) {
            /**
             * @param \ArrayObject<int, string> $observations
             */
            public function __construct(private readonly LockFactory $facteur, private readonly \ArrayObject $observations)
            {
            }

            /** Avant le premier enregistrement : lignes et imports. */
            public function prePersist(PrePersistEventArgs $args): void
            {
                if ($args->getObject() instanceof Import) {
                    $this->observer('avant les lots');
                }
            }

            /** Dernier enregistrement, après l'insertion des opérations de tous les fichiers. */
            public function preUpdate(PreUpdateEventArgs $args): void
            {
                if ($args->getObject() instanceof Import) {
                    $this->observer('après les lots');
                }
            }

            private function observer(string $moment): void
            {
                $this->observations[] = $moment.' : '.($this->facteur->createLock(EcritureOperations::VERROU)->acquire(false) ? 'verrou libre' : 'verrou tenu');
            }
        };
        $this->entityManager()->getEventManager()->addEventListener([Events::prePersist, Events::preUpdate], $ecouteur);

        $this->service()->importer([new FichierEnvoye(self::fichierUnique(1), 'a.xlsx'), new FichierEnvoye(self::fichierUnique(2), 'b.xlsx')]);

        self::assertSame([
            'avant les lots : verrou tenu',
            'avant les lots : verrou tenu',
            'après les lots : verrou tenu',
            'après les lots : verrou tenu',
        ], $observations->getArrayCopy());
    }

    // RG-53 — Messages de refus

    #[TestDox('RG-53 — Deux fichiers refusés sur trois : un message par fichier, dans l\'ordre reçu, puis le message final (scénario)')]
    public function testRG53DeuxFichiersRefusesSurTrois(): void
    {
        $lignes = \array_slice(Jeu::operations(), 0, 3);
        $lignes[2] = Classeur::operation('1003', '15/03/2022', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Coupon', 3, '150.00 EUR', 10);

        $crawler = $this->importerPlusieurs([
            self::fichier(self::fichierUnique(1), 'a.xlsx'),
            self::fichier(Classeur::fichierBrut("ID;Date\n", '.csv'), 'b.csv'),
            self::fichier(Classeur::operations($lignes), 'c.xlsx'),
        ]);

        self::assertSame([
            '« b.csv » — Fichier non reconnu : seuls les exports « Opérations » et « Opérations sur titres » du courtier au format Excel sont acceptés.',
            '« c.xlsx » — Import refusé : ligne 4 du fichier, type d\'opération « Coupon » inconnu. Aucune opération n\'a été importée.',
            'Aucun des 3 fichiers choisis n\'a été importé.',
        ], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-53 — Fichiers refusés pour des motifs différents (RG-02, RG-03, RG-07, RG-20, RG-21, RG-29, RG-58) : un message par fichier, dans l\'ordre reçu, puis le message final une seule fois')]
    public function testRG53MotifsDifferents(): void
    {
        $crawler = $this->importerPlusieurs([
            self::fichier(Classeur::fichierBrut("ID;Date\n", '.csv'), '1-csv.csv'),
            self::fichier(Classeur::operations([Classeur::operation('C1', '10/01/2022', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Coupon', 1, '10.00 EUR', 10)]), '2-type.xlsx'),
            self::fichier(Classeur::operations([Classeur::operation('T1', '07/03/2026', 'NVIDIA Corp.', 'NVDA:xnas', Jeu::NVIDIA, 'USD', 'Transfert entrant', 10, '100.00 USD', '-')]), '3-taux.xlsx'),
            self::fichier(Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 3 * 1024 * 1024), '4-gros.xlsx'),
            self::fichier(Classeur::titres([Classeur::titre('10/05/2023', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Coupon', 10)]), '5-evenement.xlsx'),
            self::fichier(Classeur::operations([Classeur::operation('1001', '05/01/2021', 'Sanofi', 'SAN:xpar', 'FR00001205789', 'EUR', 'Acheter', 1, '80.00 EUR', -81.0)]), '6-isin.xlsx'),
            self::fichier(self::fichierUnique(1), '7-partiel.xlsx', \UPLOAD_ERR_PARTIAL),
            self::fichier(self::fichierUnique(2), '8-valide.xlsx'),
        ]);

        self::assertSame([
            '« 1-csv.csv » — '.ImportRefuse::FICHIER_NON_RECONNU,
            '« 2-type.xlsx » — Import refusé : ligne 2 du fichier, type d\'opération « Coupon » inconnu. Aucune opération n\'a été importée.',
            '« 3-taux.xlsx » — Import refusé : ligne 2 du fichier, taux de change USD du 07/03/2026 indisponible. Aucune opération n\'a été importée.',
            '« 4-gros.xlsx » — '.ImportRefuse::FICHIER_TROP_VOLUMINEUX,
            '« 5-evenement.xlsx » — Import refusé : ligne 2 du fichier, événement « Coupon » inconnu. Aucune opération n\'a été importée.',
            '« 6-isin.xlsx » — Import refusé : ligne 2 du fichier, code ISIN trop long (12 caractères au maximum). Aucune opération n\'a été importée.',
            '« 7-partiel.xlsx » — '.ImportRefuse::FICHIER_MAL_RECU,
            'Aucun des 8 fichiers choisis n\'a été importé.',
        ], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-53 — Fichier de plus de 2 Mo et, dans un autre fichier, opération invalide : les deux sont signalés en une fois')]
    public function testRG53GrosFichierEtOperationInvalide(): void
    {
        $crawler = $this->importerPlusieurs([
            self::fichier(Classeur::operations([Classeur::operation('C1', '10/01/2022', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Coupon', 1, '10.00 EUR', 10)]), 'invalide.xlsx'),
            self::fichier(Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 3 * 1024 * 1024), 'gros.xlsx'),
        ]);

        self::assertCount(3, self::messages($crawler));
        self::assertStringStartsWith('« invalide.xlsx » — Import refusé : ligne 2', self::messages($crawler)[0]);
        self::assertSame('« gros.xlsx » — '.ImportRefuse::FICHIER_TROP_VOLUMINEUX, self::messages($crawler)[1]);
    }

    #[TestDox('RG-53 — Plusieurs défauts dans un même fichier : seul le premier est affiché')]
    public function testRG53PremierDefautSeul(): void
    {
        $crawler = $this->importerPlusieurs([
            self::fichier(Classeur::operations([
                Classeur::operation('C1', '10/01/2022', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Coupon', 1, '10.00 EUR', 10),
                Classeur::operation('1001', '05/01/2021', 'Sanofi', 'SAN:xpar', 'FR00001205789', 'EUR', 'Acheter', 1, '80.00 EUR', -81.0),
            ]), 'deux-defauts.xlsx'),
            self::fichier(self::fichierUnique(1), 'valide.xlsx'),
        ]);

        self::assertSame([
            '« deux-defauts.xlsx » — Import refusé : ligne 2 du fichier, type d\'opération « Coupon » inconnu. Aucune opération n\'a été importée.',
            'Aucun des 2 fichiers choisis n\'a été importé.',
        ], self::messages($crawler));
    }

    /**
     * @return iterable<string, array{\Closure(): string, string}>
     */
    public static function fichiersRefusesParmiDesValides(): iterable
    {
        yield 'RG-20 — plus de 2 Mo' => [static fn (): string => Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 3 * 1024 * 1024), ImportRefuse::FICHIER_TROP_VOLUMINEUX];
        yield 'RG-02 — vide' => [static fn (): string => Classeur::fichierBrut('', '.xlsx'), ImportRefuse::FICHIER_NON_RECONNU];
        yield 'RG-02 — non .xlsx' => [static fn (): string => Classeur::fichierBrut("ID;Date\n1;05/01/2021\n", '.csv'), ImportRefuse::FICHIER_NON_RECONNU];
    }

    /**
     * @param \Closure(): string $fichier
     */
    #[DataProvider('fichiersRefusesParmiDesValides')]
    #[TestDox('RG-53 — Fichier de plus de 2 Mo, vide ou non .xlsx parmi d\'autres valides : message précédé de son nom, aucun fichier importé')]
    public function testRG53RefuseParmiDesValides(\Closure $fichier, string $message): void
    {
        $crawler = $this->importerPlusieurs([
            self::fichier(self::fichierUnique(1), 'valide1.xlsx'),
            self::fichier($fichier(), 'mauvais.xlsx'),
            self::fichier(self::fichierUnique(2), 'valide2.xlsx'),
        ]);

        self::assertSame(['« mauvais.xlsx » — '.$message, 'Aucun des 3 fichiers choisis n\'a été importé.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-53 — Nom de fichier contenant « < », « & » ou une apostrophe : affiché tel quel, jamais interprété')]
    public function testRG53NomAvecCaracteresSpeciaux(): void
    {
        $crawler = $this->importerPlusieurs([
            self::fichier(Classeur::fichierBrut("ID;Date\n", '.csv'), 'l\'<b>&amp;.csv'),
            self::fichier(self::fichierUnique(1), 'valide.xlsx'),
        ]);

        self::assertSame('« l\'<b>&amp;.csv » — '.ImportRefuse::FICHIER_NON_RECONNU, self::messages($crawler)[0]);
        self::assertStringNotContainsString('<b>', (string) $this->client->getResponse()->getContent());
    }

    #[TestDox('RG-214, RG-52, RG-53 — Un des fichiers a les deux colonnes de montant : message précédé de son nom, aucun fichier importé')]
    public function testRG214ParmiPlusieursFichiers(): void
    {
        $crawler = $this->importerPlusieurs([
            self::fichier(self::fichierUnique(1), 'valide.xlsx'),
            self::fichier(Classeur::creer([...Classeur::ENTETES_TITRES, 'Montant comptabilisé (EUR)'], []), 'deux-colonnes.xlsx'),
        ]);

        self::assertSame([
            '« deux-colonnes.xlsx » — '.ImportRefuse::DEUX_COLONNES_DE_MONTANT,
            'Aucun des 2 fichiers choisis n\'a été importé.',
        ], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    // RG-55 — Trop de fichiers

    #[TestDox('RG-55 — 15 fichiers : acceptés')]
    public function testRG55QuinzeFichiers(): void
    {
        $crawler = $this->importerPlusieurs(self::fichiersUniques(15));

        self::assertSame(['15 fichiers importés : 15 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(15, $this->nombreOperations());
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function nombresDeFichiersExcessifs(): iterable
    {
        foreach ([16, 20, 21, 25] as $nombre) {
            yield \sprintf('RG-55 — %d fichiers', $nombre) => [$nombre];
        }
    }

    #[DataProvider('nombresDeFichiersExcessifs')]
    #[TestDox('RG-55 — Plus de 15 fichiers : refusés avec le seul message, rien n\'est importé (scénario)')]
    public function testRG55TropDeFichiers(int $nombre): void
    {
        $crawler = $this->importerPlusieurs(self::fichiersUniques($nombre));

        self::assertSame([ImportRefuse::TROP_DE_FICHIERS], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[DataProvider('nombresDeFichiersExcessifs')]
    #[TestDox('RG-55 — Plus de 15 fichiers dont un invalide : seul le message de RG-55')]
    public function testRG55TropDeFichiersDontUnInvalide(int $nombre): void
    {
        $fichiers = self::fichiersUniques($nombre - 1);
        $fichiers[] = self::fichier(Classeur::fichierBrut("ID;Date\n", '.csv'), 'invalide.csv');

        $crawler = $this->importerPlusieurs($fichiers);

        self::assertSame([ImportRefuse::TROP_DE_FICHIERS], self::messages($crawler));
    }

    // RG-56 — Envoi trop volumineux

    /**
     * @return iterable<string, array{bool, int}>
     */
    public static function envoisTropVolumineux(): iterable
    {
        foreach ([false, true] as $expiree) {
            $session = $expiree ? 'session expirée' : 'session valide';
            yield \sprintf('RG-56 — un fichier, %s', $session) => [$expiree, 1];
            yield \sprintf('RG-56 — plusieurs fichiers, %s', $session) => [$expiree, 5];
            yield \sprintf('RG-56 — plus de 15 fichiers, %s', $session) => [$expiree, 16];
        }
    }

    #[DataProvider('envoisTropVolumineux')]
    #[TestDox('RG-56 — Envoi de plus de 8 Mo (plus de 15 fichiers compris) : seul le message de RG-56, session expirée ou non (scénario « Cinq fichiers de 1,9 Mo »)')]
    public function testRG56EnvoiTropVolumineux(bool $expiree, int $nombre): void
    {
        $crawler = $this->client->request('GET', '/import');
        $formulaire = $crawler->filter('#formulaire-import')->form();
        if ($expiree) {
            $this->expirerLaPage();
        }

        $crawler = $this->client->request('POST', '/import', $formulaire->getPhpValues(), ['import' => ['fichiers' => self::fichiersUniques($nombre)]], ['CONTENT_LENGTH' => 9_500_000]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([ImportRefuse::ENVOI_TROP_VOLUMINEUX], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-56 — Exactement 8 388 608 octets en tout : pas de refus par RG-56 ; un octet de plus : refusé')]
    public function testRG56Limite(): void
    {
        $crawler = $this->client->request('GET', '/import');
        $formulaire = $crawler->filter('#formulaire-import')->form();

        $this->client->request('POST', '/import', $formulaire->getPhpValues(), ['import' => ['fichiers' => [self::fichier(self::fichierUnique(1))]]], ['CONTENT_LENGTH' => 8_388_608]);
        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSame(1, $this->nombreOperations());

        $crawler = $this->client->request('POST', '/import', $formulaire->getPhpValues(), ['import' => ['fichiers' => [self::fichier(self::fichierUnique(2))]]], ['CONTENT_LENGTH' => 8_388_609]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame([ImportRefuse::ENVOI_TROP_VOLUMINEUX], self::messages($crawler));
        self::assertSame(1, $this->nombreOperations());
    }

    // RG-57 — Message de succès

    #[TestDox('RG-57 — Deux fichiers jamais importés : « 2 fichiers importés : 12 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » (scénario)')]
    public function testRG57DeuxFichiersJamaisImportes(): void
    {
        $crawler = $this->importerPlusieurs([
            self::fichier(Classeur::operations(Jeu::operations()), 'operations.xlsx'),
            self::fichier(Classeur::titres(self::troisTitres()), 'titres.xlsx'),
        ]);

        self::assertSame(['2 fichiers importés : 12 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
    }

    #[TestDox('RG-57 — Toutes les opérations déjà présentes : « 2 fichiers importés : 0 opération(s) importée(s), 18 déjà présente(s) ignorée(s). »')]
    public function testRG57ToutesDejaPresentes(): void
    {
        $chemin = Classeur::operations(Jeu::operations());
        $this->importer($chemin);

        $crawler = $this->importerPlusieurs([self::fichier($chemin, 'copie-1.xlsx'), self::fichier($chemin, 'copie-2.xlsx')]);

        self::assertSame(['2 fichiers importés : 0 opération(s) importée(s), 18 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(9, $this->nombreOperations());
    }

    // RG-58 — Fichier mal reçu

    /**
     * @return iterable<string, array{int}>
     */
    public static function erreursDeReception(): iterable
    {
        yield 'RG-58 — reçu en partie' => [\UPLOAD_ERR_PARTIAL];
        yield 'RG-58 — impossible à conserver' => [\UPLOAD_ERR_CANT_WRITE];
    }

    #[DataProvider('erreursDeReception')]
    #[TestDox('RG-58 — Fichier mal reçu, seul : message de RG-58 sans nom, aucune opération (scénario)')]
    public function testRG58Seul(int $erreur): void
    {
        $crawler = $this->importerPlusieurs([self::fichier(self::fichierUnique(1), 'export.xlsx', $erreur)]);

        self::assertSame([ImportRefuse::FICHIER_MAL_RECU], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[DataProvider('erreursDeReception')]
    #[TestDox('RG-58 — Fichier mal reçu parmi d\'autres : message précédé de son nom, aucun fichier importé, aucun texte en anglais')]
    public function testRG58ParmiDAutres(int $erreur): void
    {
        $crawler = $this->importerPlusieurs([
            self::fichier(self::fichierUnique(1), 'bon.xlsx'),
            self::fichier(self::fichierUnique(2), 'mauvais.xlsx', $erreur),
        ]);

        self::assertSame(['« mauvais.xlsx » — '.ImportRefuse::FICHIER_MAL_RECU, 'Aucun des 2 fichiers choisis n\'a été importé.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    // RG-44 — Page expirée

    #[DataProvider('contenusDEnvoi')]
    #[TestDox('RG-44 — Session expirée et envoi de 8 Mo au plus : seul le message « La page a expiré… », quels que soient le nombre et l\'état des fichiers')]
    public function testRG44SessionExpiree(int $nombre, bool $invalide): void
    {
        $fichiers = self::fichiersUniques($nombre);
        if ($invalide) {
            $fichiers[] = self::fichier(Classeur::fichierBrut("ID;Date\n", '.csv'), 'invalide.csv');
        }
        $this->expirerLaPage();

        $crawler = $this->importerPlusieurs($fichiers);

        self::assertSame([self::PAGE_EXPIREE], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    /**
     * @return iterable<string, array{int, bool}>
     */
    public static function contenusDEnvoi(): iterable
    {
        yield 'RG-44 — aucun fichier' => [0, false];
        yield 'RG-44 — fichiers valides' => [2, false];
        yield 'RG-44 — fichier invalide' => [1, true];
        yield 'RG-44 — plus de 15 fichiers' => [16, false];
    }

    #[TestDox('RG-44 — Après un refus : boîte ouverte, fichiers à choisir de nouveau')]
    public function testRG44ApresUnRefus(): void
    {
        $crawler = $this->importerPlusieurs([self::fichier(self::fichierUnique(1), 'a.xlsx'), self::fichier(Classeur::fichierBrut("ID;Date\n", '.csv'), 'b.csv')]);

        self::assertResponseStatusCodeSame(422);
        self::assertCount(1, $crawler->filter('turbo-frame#boite'));
        self::assertCount(1, $crawler->filter('input[type=file][multiple]'));
        self::assertNull($crawler->filter('input[type=file]')->attr('value'));
    }

    // RG-46 — Boîte

    #[TestDox('RG-46 — Boîte : intitulée « Importer des exports », champ « Exports du courtier (.xlsx) » acceptant plusieurs fichiers, bouton « Importer »')]
    public function testRG46Contenu(): void
    {
        $crawler = $this->client->request('GET', '/import');

        self::assertSame('Importer des exports', $crawler->filter('#boite-titre')->text());
        self::assertSame('Exports du courtier (.xlsx)', $crawler->filter('turbo-frame#boite label')->text());
        self::assertCount(1, $crawler->filter('turbo-frame#boite input[type=file][multiple]'));
        self::assertSame('Importer', $crawler->filter('turbo-frame#boite [data-boite-action]')->text());
    }

    // Aides

    private function service(): ImportOperations
    {
        return static::getContainer()->get(ImportOperations::class);
    }

    /**
     * Export « Opérations » d'une opération unique (ID « U<n> »), jamais importée.
     */
    private static function fichierUnique(int $numero, int $annee = 2021): string
    {
        return Classeur::operations([Classeur::operation('U'.$numero, '10/01/'.$annee, 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -10)]);
    }

    /**
     * @return list<\Symfony\Component\HttpFoundation\File\UploadedFile>
     */
    private static function fichiersUniques(int $nombre): array
    {
        $fichiers = [];
        for ($i = 1; $i <= $nombre; ++$i) {
            $fichiers[] = self::fichier(self::fichierUnique($i, 2000 + $i), \sprintf('fichier-%02d.xlsx', $i));
        }

        return $fichiers;
    }

    /**
     * @return list<list<mixed>>
     */
    private static function troisTitres(): array
    {
        return [...Jeu::titres(), Classeur::titre('10/05/2023', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Dividende en espèces', 50.0)];
    }

    /**
     * @return list<mixed>
     */
    private static function achat(string $id, string $date, string $nom, string $symbole): array
    {
        return Classeur::operation($id, $date, $nom, $symbole, Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -10);
    }

    /**
     * Transfert entrant de 10 actions NVIDIA au cours de 100.00 dans la devise donnée.
     *
     * @return list<mixed>
     */
    private static function transfert(string $id, string $date, string $devise): array
    {
        return Classeur::operation($id, $date, 'NVIDIA Corp.', 'NVDA:xnas', Jeu::NVIDIA, $devise, 'Transfert entrant', 10, '100.00 '.$devise, '-');
    }
}
