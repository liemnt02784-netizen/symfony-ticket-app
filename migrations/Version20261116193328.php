<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261116193328 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE flight (id INT AUTO_INCREMENT NOT NULL, flight_number VARCHAR(8) NOT NULL, airline VARCHAR(60) NOT NULL, origin VARCHAR(3) NOT NULL, destination VARCHAR(3) NOT NULL, departure_at DATETIME NOT NULL, arrival_at DATETIME NOT NULL, price INT NOT NULL, aircraft VARCHAR(12) NOT NULL, gate VARCHAR(4) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE ticket ADD passenger_name VARCHAR(100) NOT NULL, ADD seat VARCHAR(4) NOT NULL, ADD baggage_kg INT NOT NULL, ADD total_price INT NOT NULL, ADD code VARCHAR(6) NOT NULL, ADD flight_id INT NOT NULL, DROP title, DROP description, DROP status');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA391F478C5 FOREIGN KEY (flight_id) REFERENCES flight (id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_97A0ADA377153098 ON ticket (code)');
        $this->addSql('CREATE UNIQUE INDEX uniq_flight_seat ON ticket (flight_id, seat)');
        $this->addSql('CREATE INDEX IDX_97A0ADA391F478C5 ON ticket (flight_id)');
        $this->addSql('ALTER TABLE user ADD name VARCHAR(100) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE flight');
        $this->addSql('ALTER TABLE ticket DROP FOREIGN KEY FK_97A0ADA391F478C5');
        $this->addSql('DROP INDEX UNIQ_97A0ADA377153098 ON ticket');
        $this->addSql('DROP INDEX uniq_flight_seat ON ticket');
        $this->addSql('DROP INDEX IDX_97A0ADA391F478C5 ON ticket');
        $this->addSql('ALTER TABLE ticket ADD title VARCHAR(255) NOT NULL, ADD description LONGTEXT DEFAULT NULL, ADD status VARCHAR(20) NOT NULL, DROP passenger_name, DROP seat, DROP baggage_kg, DROP total_price, DROP code, DROP flight_id');
        $this->addSql('ALTER TABLE user DROP name');
    }
}
