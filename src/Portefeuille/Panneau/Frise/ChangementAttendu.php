<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

use BcMath\Number;

/**
 * Changement du nombre d'actions d'un même titre, que la source des cours doit avoir publié comme une division : une division d'actions
 * (RG-187) ou l'effet d'un événement (RG-237). Chacun a sa règle de concordance.
 */
final readonly class ChangementAttendu
{
    /** Écart de ratio toléré pour une division : même ratio au millionième près (RG-187). */
    private const string TOLERANCE_RATIO = '0.000001';

    private function __construct(
        public string $jour,
        public ?string $evenement,
        private ?Number $ratio,
        private ?Number $avant,
        private ?Number $apres,
    ) {
    }

    /**
     * @param string $jour « AAAA-MM-JJ »
     */
    public static function division(string $jour, Number $ratio): self
    {
        return new self($jour, null, $ratio, null, null);
    }

    /**
     * @param string $jour      « AAAA-MM-JJ »
     * @param string $evenement libellé de l'événement (RG-221)
     */
    public static function effet(string $jour, string $evenement, Number $avant, Number $apres): self
    {
        return new self($jour, $evenement, null, $avant, $apres);
    }

    /**
     * Un effet concorde si la quantité d'avant multipliée par le ratio publié donne le nombre saisi à moins d'une action près : les rompus.
     */
    public function concorde(Number $ratioPublie): bool
    {
        if (null !== $this->ratio) {
            return self::absolu($this->ratio->sub($ratioPublie))->compare(self::TOLERANCE_RATIO) <= 0;
        }
        $obtenu = ($this->avant ?? throw new \LogicException('Un effet a une quantité d\'avant.'))->mul($ratioPublie);

        return self::absolu($obtenu->sub($this->apres ?? throw new \LogicException('Un effet a un nombre obtenu.')))->compare(1) < 0;
    }

    private static function absolu(Number $nombre): Number
    {
        return $nombre->compare(0) < 0 ? new Number(0)->sub($nombre) : $nombre;
    }
}
