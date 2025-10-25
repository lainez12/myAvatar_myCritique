<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251022094937 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE "user" ADD roles JSON NOT NULL');
        $this->addSql('ALTER TABLE "user" ADD nom_photo_de_profil VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" DROP bio');
        $this->addSql('ALTER TABLE "user" DROP linkedin');
        $this->addSql('ALTER TABLE "user" DROP github');
        $this->addSql('ALTER TABLE "user" DROP discord');
        $this->addSql('ALTER TABLE "user" DROP rib');
        $this->addSql('ALTER TABLE "user" DROP num_ss');
        $this->addSql('ALTER TABLE "user" ALTER email TYPE VARCHAR(180)');
        $this->addSql('ALTER TABLE "user" RENAME COLUMN mdphash TO password');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL ON "user" (email)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('DROP INDEX UNIQ_IDENTIFIER_EMAIL');
        $this->addSql('ALTER TABLE "user" ADD linkedin VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD github VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD discord VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD rib VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD num_ss VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" DROP roles');
        $this->addSql('ALTER TABLE "user" ALTER email TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE "user" RENAME COLUMN nom_photo_de_profil TO bio');
        $this->addSql('ALTER TABLE "user" RENAME COLUMN password TO mdphash');
    }
}
