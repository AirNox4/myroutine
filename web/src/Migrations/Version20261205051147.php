<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261205051147 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE early_access_signup ADD invited_at DATETIME DEFAULT NULL, ADD invited_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE early_access_signup ADD CONSTRAINT FK_1B91DF54A7B4A7E3 FOREIGN KEY (invited_by_id) REFERENCES `admin` (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_1B91DF54A7B4A7E3 ON early_access_signup (invited_by_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE early_access_signup DROP FOREIGN KEY FK_1B91DF54A7B4A7E3');
        $this->addSql('DROP INDEX IDX_1B91DF54A7B4A7E3 ON early_access_signup');
        $this->addSql('ALTER TABLE early_access_signup DROP invited_at, DROP invited_by_id');
    }
}
