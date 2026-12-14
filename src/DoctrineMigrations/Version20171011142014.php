<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20171011142014 extends AbstractMigration
{
    public function up(Schema $schema): void {}

    public function postUp(Schema $schema): void
    {
        // We need every proposal form to have a notification configuration
        $proposalForms = $this->connection->fetchAllAssociative(query: 'SELECT * from proposal_form');
        foreach ($proposalForms as $proposalForm) {
            if (!$proposalForm['notification_configuration_id']) {
                $this->connection->insert(table: 'notifications_configuration', data: [
                    'entity' => 'proposalForm',
                    'on_create' => 0,
                    'on_update' => 0,
                    'on_delete' => 0,
                ]);
                $id = $this->connection->lastInsertId();
                $this->connection->update(
                    table: 'proposal_form',
                    data: ['notification_configuration_id' => $id],
                    criteria: ['id' => $proposalForm['id']]
                );
            }
        }

        // Make sure blog post slug is unique
        $posts = $this->connection->fetchAllAssociative(query: 'SELECT * from blog_post');
        $count = 0;
        foreach ($posts as $post) {
            if ('reponse-officielle' === $post['slug']) {
                $this->connection->update(
                    table: 'blog_post',
                    data: ['slug' => 'reponse-officielle-' . $count],
                    criteria: ['id' => $post['id']]
                );
                ++$count;
            }
        }
    }

    public function down(Schema $schema): void {}
}
