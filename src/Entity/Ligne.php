<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LigneRepository;
use BcMath\Number;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une action détenue ou l'ayant été, identifiée par son code ISIN (RG-05).
 */
#[ORM\Entity(repositoryClass: LigneRepository::class)]
class Ligne
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Date conventionnelle posée par la suppression d'un import : plus ancienne que toute opération (RG-36). */
    private const string DATE_A_REMPLACER = '0001-01-01';

    /** Début d'un nom d'instrument annoté par le courtier (RG-218). */
    private const string MARQUE_ANNOTATION = '*';

    /**
     * Date de l'opération qui a fourni le nom et le symbole : seule une opération plus récente les remplace (RG-05).
     * La date conventionnelle 0001-01-01 signale un nom et un symbole à remplacer au prochain import (RG-36).
     */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $instrumentDate;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $coursEur = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $coursDate = null;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $coursDeviseValeur = null;

    #[ORM\Column(length: 3, nullable: true)]
    private ?string $coursDevise = null;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 8, nullable: true)]
    private ?string $coursTaux = null;

    public function __construct(
        #[ORM\Column(length: 12, unique: true)]
        public private(set) string $isin,
        #[ORM\Column(length: 255)]
        public private(set) string $instrument,
        #[ORM\Column(length: 32, nullable: true)]
        public private(set) ?string $symbole,
        \DateTimeImmutable $dateOperation,
    ) {
        $this->instrumentDate = $dateOperation;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Le nom affiché est celui de l'instrument de l'opération la plus récente (RG-05). Un nom annoté par le courtier (« * … ») n'est retenu que faute
     * de mieux (RG-218) : il ne modifie ni le nom ni le symbole, même absent, d'une ligne au nom non annoté, et un nom non annoté le remplace quelle
     * que soit sa date.
     */
    public function renseignerInstrument(string $instrument, ?string $symbole, \DateTimeImmutable $dateOperation): void
    {
        $annote = str_starts_with($instrument, self::MARQUE_ANNOTATION);
        $actuelAnnote = str_starts_with($this->instrument, self::MARQUE_ANNOTATION);
        if ($annote && !$actuelAnnote) {
            return;
        }
        if ($annote === $actuelAnnote && $dateOperation < $this->instrumentDate) {
            return;
        }

        $this->instrument = $instrument;
        $this->symbole = $symbole ?? $this->symbole;
        $this->instrumentDate = $dateOperation;
    }

    /**
     * Après la suppression d'un import, le prochain import contenant la ligne remplace son nom et son symbole, quelle que
     * soit la date de ses opérations (RG-36).
     */
    public function remplacerInstrumentAuProchainImport(): void
    {
        $this->instrumentDate = new \DateTimeImmutable(self::DATE_A_REMPLACER);
    }

    public function instrumentARemplacer(): bool
    {
        return self::DATE_A_REMPLACER === $this->instrumentDate->format('Y-m-d');
    }

    /**
     * Conserve le dernier cours obtenu en ligne, converti en euros (RG-16, RG-18).
     */
    public function enregistrerCours(Number $coursEur, \DateTimeImmutable $date, Number $valeurDevise, string $devise, Number $taux): void
    {
        $this->coursEur = $coursEur->round(6)->value;
        $this->coursDate = $date;
        $this->coursDeviseValeur = $valeurDevise->round(6)->value;
        $this->coursDevise = $devise;
        $this->coursTaux = $taux->round(8)->value;
    }

    public function coursEur(): ?Number
    {
        return null === $this->coursEur ? null : new Number($this->coursEur);
    }

    public function coursDate(): ?\DateTimeImmutable
    {
        return $this->coursDate;
    }

    /**
     * Dernier cours dans la devise de cotation ; `null` pour un cours récupéré avant la conservation de la devise.
     */
    public function coursDeviseValeur(): ?Number
    {
        return null === $this->coursDeviseValeur ? null : new Number($this->coursDeviseValeur);
    }

    public function coursDevise(): ?string
    {
        return $this->coursDevise;
    }
}
