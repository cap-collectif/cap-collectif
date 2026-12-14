<?php

namespace Application\Migrations;

use Cocur\Slugify\Slugify;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

class Version20170830143518 extends AbstractMigration
{
    public function up(Schema $schema): void {}

    public function postUp(Schema $schema): void
    {
        $proposals = $this->connection->fetchAllAssociative(query: 'SELECT * FROM proposal');
        $slugify = new Slugify();
        foreach ($proposals as $proposal) {
            if ($proposal['answer_id']) {
                $answer = $this->connection->fetchAllAssociative(
                    query: 'SELECT * from answer where answer.id = ' . $proposal['answer_id']
                )[0];
                if (!$answer['title']) {
                    $answer['title'] = 'Réponse officielle';
                }
                $news = [
                    'title' => $answer['title'],
                    'body' => $answer['body'],
                    'slug' => $slugify->slugify(string: $answer['title']),
                    'is_published' => 1,
                    'published_at' => $answer['created_at'],
                    'created_at' => $answer['created_at'],
                    'updated_at' => $answer['updated_at'],
                    'is_commentable' => 1,
                    'dislayed_on_blog' => 0,
                ];
                $this->connection->insert(table: 'blog_post', data: $news);
                $postId = $this->connection->lastInsertId();
                $this->connection->insert(table: 'blog_post_authors', data: [
                    'post_id' => $postId,
                    'user_id' => $answer['author_id'],
                ]);
                $this->connection->insert(table: 'proposal_post', data: [
                    'post_id' => $postId,
                    'proposal_id' => $proposal['id'],
                ]);
                $this->connection->delete(table: 'answer', criteria: ['id' => $answer['id']]);
            }
        }
    }

    public function down(Schema $schema): void {}
}
