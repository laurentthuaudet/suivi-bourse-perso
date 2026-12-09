<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209140204 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Historique des cours de chaque ligne, divisions publiées par la source, état par ligne et taux de change quotidiens (RG-180 à RG-190).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE cours_ligne (jour DATE NOT NULL, cloture NUMERIC(18, 6) NOT NULL, ligne_id INT NOT NULL, PRIMARY KEY (ligne_id, jour))');
        $this->addSql('CREATE INDEX IDX_679652555A438E76 ON cours_ligne (ligne_id)');
        $this->addSql('CREATE TABLE division_cours_ligne (jour DATE NOT NULL, numerateur NUMERIC(18, 6) NOT NULL, denominateur NUMERIC(18, 6) NOT NULL, ligne_id INT NOT NULL, PRIMARY KEY (ligne_id, jour))');
        $this->addSql('ALTER TABLE division_cours_ligne ADD CONSTRAINT ck_division_cours_ligne_positive CHECK (numerateur > 0 AND denominateur > 0)');
        $this->addSql('CREATE INDEX IDX_A0F4E2A45A438E76 ON division_cours_ligne (ligne_id)');
        $this->addSql('CREATE TABLE etat_historique_ligne (devise VARCHAR(3) DEFAULT NULL, dernier_rechargement_complet DATE DEFAULT NULL, couvert_jusqu_au DATE DEFAULT NULL, sans_resultat_le DATE DEFAULT NULL, ligne_id INT NOT NULL, PRIMARY KEY (ligne_id))');
        $this->addSql('CREATE TABLE taux_change (devise VARCHAR(3) NOT NULL, jour DATE NOT NULL, taux NUMERIC(18, 8) NOT NULL, PRIMARY KEY (devise, jour))');
        $this->addSql('ALTER TABLE cours_ligne ADD CONSTRAINT FK_679652555A438E76 FOREIGN KEY (ligne_id) REFERENCES ligne (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE division_cours_ligne ADD CONSTRAINT FK_A0F4E2A45A438E76 FOREIGN KEY (ligne_id) REFERENCES ligne (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE etat_historique_ligne ADD CONSTRAINT FK_29D146355A438E76 FOREIGN KEY (ligne_id) REFERENCES ligne (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE cours_ligne DROP CONSTRAINT FK_679652555A438E76');
        $this->addSql('ALTER TABLE division_cours_ligne DROP CONSTRAINT FK_A0F4E2A45A438E76');
        $this->addSql('ALTER TABLE etat_historique_ligne DROP CONSTRAINT FK_29D146355A438E76');
        $this->addSql('DROP TABLE cours_ligne');
        $this->addSql('DROP TABLE division_cours_ligne');
        $this->addSql('DROP TABLE etat_historique_ligne');
        $this->addSql('DROP TABLE taux_change');
    }
}
