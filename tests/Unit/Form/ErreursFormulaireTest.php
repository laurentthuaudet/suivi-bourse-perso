<?php

declare(strict_types=1);

namespace App\Tests\Unit\Form;

use App\Form\ErreursFormulaire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\Forms;
use Symfony\Component\Security\Csrf\CsrfToken;

final class ErreursFormulaireTest extends TestCase
{
    /**
     * @return iterable<string, array{bool, bool, list<string>}>
     */
    public static function cas(): iterable
    {
        yield 'RG-44 — page expirée seule : conservée' => [true, false, ['La page a expiré.']];
        yield 'RG-22, RG-44 — page expirée et erreur de champ (EF-6) : la page expirée seule' => [true, true, ['La page a expiré.']];
        yield 'RG-44 — erreur de champ seule : conservée' => [false, true, ['Champ refusé.']];
        yield 'RG-44 — aucune erreur' => [false, false, []];
    }

    /**
     * @param list<string> $attendu
     */
    #[DataProvider('cas')]
    #[TestDox('RG-22, RG-44 — Un seul message quand la page a expiré (EF-6)')]
    public function testRG44PageExpireeSeule(bool $expiree, bool $erreurDeChamp, array $attendu): void
    {
        $formulaire = Forms::createFormFactory()->createBuilder()->add('champ')->getForm();
        if ($erreurDeChamp) {
            $formulaire->get('champ')->addError(new FormError('Champ refusé.'));
        }
        if ($expiree) {
            $formulaire->addError(new FormError('La page a expiré.', null, [], null, new CsrfToken('id', 'valeur')));
        }

        ErreursFormulaire::isolerLaPageExpiree($formulaire);

        self::assertSame($attendu, ErreursFormulaire::messages($formulaire));
    }
}
