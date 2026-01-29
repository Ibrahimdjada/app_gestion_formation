<?php

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260122UserNotificationsArray extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change user.notification from TEXT to JSON (notifications array)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user CHANGE notification notifications JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user CHANGE notifications notification LONGTEXT DEFAULT NULL');
    }
}
