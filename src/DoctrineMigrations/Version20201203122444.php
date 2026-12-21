<?php

declare(strict_types=1);

namespace Application\Migrations;

use Capco\AppBundle\Entity\Locale;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Id\UuidGenerator;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class Version20201203122444 extends AbstractMigration implements ContainerAwareInterface
{
    private ?ContainerInterface $container = null;
    private EntityManagerInterface $em;
    private UuidGenerator $generator;

    public function setContainer(?ContainerInterface $container = null): void
    {
        $this->container = $container;
        $this->em = $this->container->get(id: 'doctrine')->getManager();
        $this->generator = new UuidGenerator();
    }

    public function getDescription(): string
    {
        return 'official response 2';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        // schema changes are made in Version20201130152444
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            condition: 'mysql' !== $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        // schema changes are made in Version20201130152444
    }

    /**
     * POST UP.
     */
    public function postUp(Schema $schema): void
    {
        // create responses
        $officialResponsesDataInPosts = $this->getOfficialResponsesDataInPosts();

        // remove doublons
        $filtered = [];
        foreach ($officialResponsesDataInPosts as $datum) {
            if ($datum['proposal_id']) {
                $filtered[$datum['proposal_id']] = $datum;
            }
        }

        foreach ($filtered as $data) {
            $this->createOfficialResponseFromPostData(data: $data);
        }

        // add constraints
        $this->connection->exec(
            sql: 'ALTER TABLE proposal_decision ADD CONSTRAINT FK_65F782602E3F174A FOREIGN KEY (official_response_id) REFERENCES official_response (id)'
        );
        $this->connection->exec(
            sql: 'CREATE UNIQUE INDEX UNIQ_65F782602E3F174A ON proposal_decision (official_response_id)'
        );

        // remove proposaldecision.post
        $this->connection->exec(
            sql: 'ALTER TABLE proposal_decision DROP FOREIGN KEY FK_65F782604B89032C'
        );
        $this->connection->exec(sql: 'DROP INDEX UNIQ_65F782604B89032C ON proposal_decision');
        $this->connection->exec(sql: 'ALTER TABLE proposal_decision DROP post_id');

        // remove posts that were official responses
        foreach ($officialResponsesDataInPosts as $data) {
            $this->removeDataFromPosts(data: $data);
        }
    }

    /**
     * POST DOWN.
     */
    public function postDown(Schema $schema): void
    {
        // recreate posts that were official responses
        $officialResponsesData = $this->getOfficialResponsesData();
        foreach ($officialResponsesData as $key => $officialResponseData) {
            $officialResponsesData[$key]['id'] = $this->createPostFromOfficialResponseData(
                officialResponseData: $officialResponseData
            );
        }

        // remove new tables
        $this->connection->exec(sql: 'DROP TABLE official_response');
        $this->connection->exec(sql: 'DROP TABLE official_response_author');
        $this->connection->exec(
            sql: 'ALTER TABLE proposal_decision CHANGE official_response_id post_id CHAR(36) NOT NULL COMMENT \'(DC2Type:guid)\''
        );

        // restore posts in official responses
        foreach ($officialResponsesData as $officialResponseData) {
            if ($officialResponseData['proposal_decision_id']) {
                $this->addPostInProposalDecision(
                    proposalDecisionId: $officialResponseData['proposal_decision_id'],
                    blogPostId: $officialResponseData['id']
                );
            }
        }

        // restore constraints
        $this->connection->exec(
            sql: 'ALTER TABLE proposal_decision ADD CONSTRAINT FK_65F782604B89032C FOREIGN KEY (post_id) REFERENCES blog_post (id)'
        );
        $this->connection->exec(
            sql: 'CREATE UNIQUE INDEX UNIQ_65F782604B89032C ON proposal_decision (post_id)'
        );
    }

    private function getOfficialResponsesDataInPosts(): array
    {
        return $this->connection->fetchAllAssociative(
            query: "
            SELECT
                bp.id as post_id, bp.is_published, bp.published_at, bp.updated_at, bp.created_at,
                bpt.body,
                pp.proposal_id,
                pd.id as proposal_decision_id
            FROM
                blog_post bp
            JOIN
                blog_post_translation bpt ON bpt.translatable_id = bp.id
            JOIN
                proposal_post pp ON pp.post_id = bp.id
            LEFT JOIN
                proposal_decision pd ON pd.post_id = bp.id
            WHERE
                title REGEXP \"^[Rr][eé]ponse\"
                OR title REGEXP \"[Rr]ecevabilité\"
                OR title REGEXP \"[Vv]alidé\"
                OR title REGEXP \"[Cc]ommentaire\"
                OR title REGEXP \"[Cc]onformité\"
                OR title REGEXP \"[Aa]nalyse\"
                OR title LIKE \"Conclusion de l'analyse du projet\"
                OR title LIKE \"Projet non retenu\"
            "
        );
    }

    private function createOfficialResponseFromPostData(array $data): void
    {
        $postId = $data['post_id'];
        unset($data['post_id']);
        $proposalDecisionId = $data['proposal_decision_id'];
        unset($data['proposal_decision_id']);
        $data['id'] = $this->generator->generate(em: $this->em, entity: null);
        $this->connection->insert(table: 'official_response', data: $data);
        $this->addAuthorsToOfficialResponses(postId: $postId, data: $data);
        if ($proposalDecisionId) {
            $this->addOfficialResponseInProposalDecision(proposalDecisionId: $proposalDecisionId, data: $data);
        }
    }

    private function addAuthorsToOfficialResponses(string $postId, array $data): void
    {
        $authorsData = $this->connection->fetchAllAssociative(
            query: 'SELECT user_id FROM blog_post_authors WHERE post_id = ?',
            params: [$postId]
        );
        foreach ($authorsData as $authorsDatum) {
            $this->connection->insert(table: 'official_response_author', data: [
                'user_id' => $authorsDatum['user_id'],
                'official_response_id' => $data['id'],
            ]);
        }
    }

    private function addOfficialResponseInProposalDecision(
        string $proposalDecisionId,
        array $data
    ): void {
        $this->connection->update(
            table: 'proposal_decision',
            data: ['official_response_id' => $data['id']],
            criteria: ['id' => $proposalDecisionId]
        );
    }

    private function removeDataFromPosts(array $data): void
    {
        $this->connection->delete(table: 'blog_post', criteria: ['id' => $data['post_id']]);
    }

    private function getOfficialResponsesData(): array
    {
        return $this->connection->fetchAllAssociative(
            query: '
            SELECT
                resp.id as official_response_id,
                resp.body,
                resp.proposal_id,
                resp.is_published, resp.updated_at, resp.created_at,
                pd.id as proposal_decision_id
            FROM
                official_response resp
            LEFT JOIN
                proposal_decision pd on pd.official_response_id = resp.id
            '
        );
    }

    private function createPostFromOfficialResponseData(array $officialResponseData): string
    {
        $blogPostData = [
            'id' => $this->generator->generate(em: $this->em, entity: null),
            'dislayed_on_blog' => 0,
            'comments_count' => 0,
            'is_commentable' => 0,
            'is_published' => $officialResponseData['is_published'],
            'published_at' => $officialResponseData['is_published']
                ? $officialResponseData['created_at']
                : null,
            'updated_at' => $officialResponseData['updated_at'],
            'created_at' => $officialResponseData['created_at'],
        ];
        $this->connection->insert(table: 'blog_post', data: $blogPostData);

        $this->translatePost(blogPostId: $blogPostData['id'], data: $officialResponseData);

        $this->addAuthorsToPosts(
            officialResponseId: $officialResponseData['official_response_id'],
            blogPostId: $blogPostData['id']
        );

        return $blogPostData['id'];
    }

    private function addAuthorsToPosts(string $officialResponseId, string $blogPostId): void
    {
        $authorsData = $this->connection->fetchAllAssociative(
            query: 'SELECT user_id FROM official_response_author WHERE official_response_id = ?',
            params: [$officialResponseId]
        );
        foreach ($authorsData as $authorsDatum) {
            $this->connection->insert(table: 'blog_post_authors', data: [
                'user_id' => $authorsDatum['user_id'],
                'post_id' => $blogPostId,
            ]);
        }
    }

    private function addPostInProposalDecision(string $proposalDecisionId, string $blogPostId): void
    {
        $this->connection->update(
            table: 'proposal_decision',
            data: ['post_id' => $blogPostId],
            criteria: ['id' => $proposalDecisionId]
        );
    }

    private function translatePost(string $blogPostId, array $data): void
    {
        $id = $this->generator->generate(em: $this->em, entity: null);
        $blogPostTranslationData = [
            'id' => $id,
            'translatable_id' => $blogPostId,
            'slug' => "Réponse officielle {$id}",
            'title' => 'Réponse officielle',
            'body' => $data['body'],
            'locale' => $this->em->getRepository(Locale::class)->findDefaultLocale(),
        ];
        $this->connection->insert(table: 'blog_post_translation', data: $blogPostTranslationData);
    }
}
