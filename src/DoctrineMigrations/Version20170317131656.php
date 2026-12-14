<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20170317131656 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql(
            sql: 'ALTER TABLE registration_form ADD bottom_text_displayed TINYINT(1) NOT NULL, ADD top_text_displayed TINYINT(1) NOT NULL, ADD top_text LONGTEXT NOT NULL, ADD bottom_text LONGTEXT NOT NULL'
        );
    }

    public function postUp(Schema $schema): void
    {
        $form = $this->connection->fetchOne(query: 'SELECT id FROM registration_form');
        $bottomText = $this->connection->fetchOne(
            query: 'SELECT value FROM site_parameter WHERE keyname = "signin.text.bottom"'
        );
        $topText = $this->connection->fetchOne(
            query: 'SELECT value FROM site_parameter WHERE keyname = "signin.text.top"'
        );

        if (\is_array(value: $form)) {
            $this->connection->update(
                table: 'registration_form',
                data: [
                    'bottom_text_displayed' => \count(value: $bottomText) > 0,
                    'top_text_displayed' => \count(value: $topText) > 0,
                    'top_text' => $topText,
                    'bottom_text' => $bottomText,
                ],
                criteria: ['id' => $form[0]]
            );
        }

        $this->connection->delete(table: 'site_parameter', criteria: ['keyname' => 'signin.text.top']);
        $this->connection->delete(table: 'site_parameter', criteria: ['keyname' => 'signin.text.bottom']);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            sql: 'ALTER TABLE registration_form DROP bottom_text_displayed, DROP top_text_displayed, DROP top_text, DROP bottom_text'
        );
    }
}
