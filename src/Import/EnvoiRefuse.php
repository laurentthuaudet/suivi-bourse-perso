<?php

declare(strict_types=1);

namespace App\Import;

/**
 * Envoi dont au moins un fichier est refusé : rien n'est importé (RG-52) ; les messages sont affichés tels quels (RG-53).
 */
final class EnvoiRefuse extends \RuntimeException
{
    /**
     * @param list<string> $messages
     */
    private function __construct(public readonly array $messages)
    {
        parent::__construct(implode(' ', $messages));
    }

    /**
     * Un fichier seul : son message, sans nom. Plusieurs : un message par fichier refusé, dans l'ordre reçu, puis le message final (RG-53).
     *
     * @param non-empty-list<array{nom: string, message: string}> $refus      fichiers refusés, dans l'ordre reçu
     * @param positive-int                                        $nbFichiers nombre de fichiers de l'envoi
     */
    public static function depuis(array $refus, int $nbFichiers): self
    {
        if (1 === $nbFichiers) {
            return new self([$refus[0]['message']]);
        }

        $messages = array_map(static fn (array $r): string => \sprintf('« %s » — %s', $r['nom'], $r['message']), $refus);
        $messages[] = \sprintf('Aucun des %d fichiers choisis n\'a été importé.', $nbFichiers);

        return new self($messages);
    }
}
