<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table contact';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE contact (
                id INT AUTO_INCREMENT NOT NULL,
                dateOfCreation DATETIME NOT NULL,
                dateOfUpdate DATETIME NOT NULL,
                email VARCHAR(255) NOT NULL,
                object VARCHAR(50) NOT NULL,
                content LONGTEXT NOT NULL,
                INDEX idx_contact_email_creation (email, dateOfCreation),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE contact');
    }
}
