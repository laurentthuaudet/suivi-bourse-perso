<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205220954 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Opération exclue du calcul (RG-93) : toutes les opérations existantes restent incluses.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE operation ADD exclue_du_calcul BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE operation DROP exclue_du_calcul');
    }
}
