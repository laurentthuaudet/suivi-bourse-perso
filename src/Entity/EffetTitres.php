<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\EffetTitresRepository;
use BcMath\Number;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ce que l'utilisateur a saisi sur des actions : à une date, celles d'un titre deviennent le nombre obtenu, du même titre (effet d'un
 * événement, RG-224) ou d'un autre auquel le titre est rattaché (RG-226, RG-227). Sans événement, c'est un rattachement.
 *
 * L'unicité de l'événement et du successeur est garantie en base, avec les contrôles des quantités (migration).
 * Aucun côté inverse sur Operation : il coûterait une requête par opération.
 */
#[ORM\Entity(repositoryClass: EffetTitresRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_effet_titres_successeur', columns: ['ligne_id'], options: ['where' => '(ligne_cible_id IS NOT NULL)'])]
class EffetTitres
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @var numeric-string */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6)]
    private string $quantiteAvant;

    /** @var numeric-string */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6)]
    private string $quantiteApres;

    private function __construct(
        #[ORM\OneToOne]
        #[ORM\JoinColumn(onDelete: 'CASCADE')]
        public private(set) ?Operation $operation,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public private(set) Ligne $ligne,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'CASCADE')]
        public private(set) ?Ligne $ligneCible,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        public private(set) \DateTimeImmutable $date,
        Number $quantiteAvant,
        Number $quantiteApres,
    ) {
        $this->quantiteAvant = $quantiteAvant->round(6)->value;
        $this->quantiteApres = $quantiteApres->round(6)->value;
    }

    /**
     * Effet d'un événement de titres : le titre et la date sont ceux de l'opération.
     *
     * @param Ligne|null $cible nouveau titre, `null` pour « Même titre »
     */
    public static function deLEvenement(Operation $evenement, ?Ligne $cible, Number $quantiteAvant, Number $quantiteApres): self
    {
        return new self($evenement, $evenement->ligne, $cible, $evenement->date, $quantiteAvant, $quantiteApres);
    }

    /**
     * Rattachement sans événement (RG-227).
     */
    public static function rattachement(Ligne $ancien, Ligne $cible, \DateTimeImmutable $date, Number $quantiteAvant, Number $quantiteApres): self
    {
        return new self(null, $ancien, $cible, $date, $quantiteAvant, $quantiteApres);
    }

    /**
     * Effet non enregistré, qui ne sert qu'à lire dans le parcours la quantité détenue avant une saisie (RG-224, RG-234).
     */
    public static function provisoire(Ligne $titre, ?Operation $evenement, ?Ligne $cible, \DateTimeImmutable $date): self
    {
        return new self($evenement, $titre, $cible, $date, new Number(1), new Number(1));
    }

    /**
     * La saisie est modifiée (RG-224, RG-243) : la quantité d'avant redevient celle du jour, ce qui retire la mention « à vérifier ».
     */
    public function modifier(?Ligne $cible, \DateTimeImmutable $date, Number $quantiteAvant, Number $quantiteApres): void
    {
        $this->ligneCible = $cible;
        $this->date = $date;
        $this->quantiteAvant = $quantiteAvant->round(6)->value;
        $this->quantiteApres = $quantiteApres->round(6)->value;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Quantité détenue avant, au moment de la saisie (RG-231).
     */
    public function quantiteAvant(): Number
    {
        return new Number($this->quantiteAvant);
    }

    /**
     * Nombre d'actions saisi.
     */
    public function quantiteApres(): Number
    {
        return new Number($this->quantiteApres);
    }
}
