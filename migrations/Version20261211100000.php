<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Retire les index sur ligne_id de cours_ligne et division_cours_ligne : la clé primaire (ligne_id, jour) les couvre déjà.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_679652555A438E76');
        $this->addSql('DROP INDEX IDX_A0F4E2A45A438E76');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE INDEX IDX_679652555A438E76 ON cours_ligne (ligne_id)');
        $this->addSql('CREATE INDEX IDX_A0F4E2A45A438E76 ON division_cours_ligne (ligne_id)');
    }
}
