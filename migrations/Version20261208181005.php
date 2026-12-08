<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208181005 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Date du dernier rechargement complet de la source du CW8 (RG-159, RG-160).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE etat_historique_cw8 (id INT NOT NULL, dernier_rechargement_complet DATE DEFAULT NULL, PRIMARY KEY (id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE etat_historique_cw8');
    }
}
