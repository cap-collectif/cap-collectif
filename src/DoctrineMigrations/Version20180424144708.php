<?php

namespace Application\Migrations;

use Capco\AppBundle\Entity\CommentVote;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\VoteType;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\EntityManager;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20180424144708 extends AbstractMigration implements ContainerAwareInterface
{
    private $container;

    public function setContainer(?ContainerInterface $container = null)
    {
        $this->container = $container;
    }

    public function postUp(Schema $schema): void
    {
        $em = $this->container->get('doctrine.orm.entity_manager');
        $ideas = $this->connection->fetchAllAssociative(
            query: 'SELECT id,object,title,author_id,is_enabled,is_trashed,body,theme_id,created_at,updated_at,media_id FROM idea',
        );
        if (!empty($ideas)) {
            // ------********************************************************------
            // ------* create anonymous users from ideas for proposal votes *------
            // ------********************************************************------
            $this->write(message: '-> searching votes where user is not set then create if not exist');
            $votesWithoutUser = $this->connection->fetchAllAssociative(
                query: "SELECT id,email,voter_id,username FROM votes WHERE voteType = 'idea' AND voter_id IS NULL",
                params: ['']
            );
            $this->createUserFromAnonymous(em: $em, votesWithoutUser: $votesWithoutUser);
            // --------------------*************************--------------------
            // --------------------* create project & step *--------------------
            // --------------------*************************--------------------
            $this->write(message: '-> create project boite à idées');
            $collectStep = (new CollectStep())
                ->setTitle(title: 'Dépôt')
                ->setLabel(label: 'Dépôt')
                ->setTimeless(true)
                ->setVoteType(VoteType::SIMPLE)
            ;
            $project = (new Project())
                ->setTitle(title: 'Boîte à idées')
                ->setIsEnabled(true)
                ->setAuthor(
                    $em
                        ->getRepository(User::class)
                        ->findOneBy(['email' => 'admin@cap-collectif.com'])
                )
                ->setCreatedAt(new \DateTime(datetime: 'now'))
                ->setPublishedAt(new \DateTime(datetime: 'now'))
                ->setUpdatedAt(new \DateTime(datetime: 'now'))
            ;
            $project->addStep(
                (new ProjectAbstractStep())
                    ->setProject(project: $project)
                    ->setStep(step: $collectStep)
                    ->setPosition(position: 1)
            );
            $em->persist($project);
            // --------------------*************************---------------------
            // --------------------*  create proposalForm  *---------------------
            // --------------------*************************---------------------
            $this->write(message: '-> create proposalForm');
            $question = (new SimpleQuestion())
                ->setTitle(title: 'Objectif')
                ->setType(type: AbstractQuestion::QUESTION_TYPE_MULTILINE_TEXT)
            ;
            $questionnaireQuestion = (new QuestionnaireAbstractQuestion())
                ->setPosition(position: 0)
                ->setQuestion(question: $question)
            ;
            $proposalForm = (new ProposalForm())
                ->setTitle(title: 'Boîte à idées')
                ->setDescription(description: 'Partagez vos idées !')
                ->addQuestion(question: $questionnaireQuestion)
                ->setStep(step: $project->getSteps()[0]->getStep())
            ;
            $em->persist($proposalForm);
            // -----------------********************************-------------------
            // -----------------* import ideas into proposals  *-------------------
            // -----------------********************************-------------------
            $this->write(message: '-> import ideas into proposals');
            $this->importIdeas(em: $em, proposalForm: $proposalForm, ideas: $ideas);

            $this->removeIdeas();

            return;
        }

        $this->write(message: 'Skipping migration, no ideas to import...');
    }

    public function importIdeas(EntityManager $em, ProposalForm $proposalForm, array $ideas)
    {
        $output = new ConsoleOutput();
        $progress = new ProgressBar(output: $output, max: \count(value: $ideas));
        $questions = $proposalForm->getRealQuestions()->first();
        foreach ($ideas as $idea) {
            $response = (new ValueResponse())->setValue(value: $idea['object'])->setQuestion(question: $questions);
            $proposal = (new Proposal())
                ->setProposalForm(proposalForm: $proposalForm)
                ->setTitle(title: $idea['title'])
                ->setAuthor(
                    author: $em->getRepository(entityName: User::class)->findOneBy(criteria: ['id' => $idea['author_id']])
                )
                ->setEnabled($idea['is_enabled'])
                ->setIsTrashed($idea['is_trashed'])
                ->setBody($idea['body'])
                ->setTheme($em->getRepository(entityName: Theme::class)->findOneBy(criteria: ['id' => $idea['theme_id']]))
                ->setCreatedAt(new \DateTime(datetime: $idea['created_at']))
                ->addResponse($response)
                ->setUpdatedAt(new \DateTime(datetime: $idea['updated_at']))
            ;
            if ($idea['media_id']) {
                $proposal->setMedia(
                    $em->getRepository(entityName: Media::class)->findOneBy(criteria: ['id' => $idea['media_id']])
                );
            }
            // -----------------**************************************************----------------
            // -----------------* import ideas votes & create user if no account *----------------
            // -----------------**************************************************----------------
            $ideaVotes = $this->connection->fetchAllAssociative(
                query: 'SELECT private,created_at,voter_id,username,email,ip_address FROM votes WHERE idea_id = :id',
                params: ['id' => $idea['id']]
            );
            foreach ($ideaVotes as $ideaVote) {
                $vote = (new ProposalCollectVote())
                    ->setProposal(proposal: $proposal)
                    ->setPrivate(private: $ideaVote['private'])
                    ->setCollectStep($proposal->getStep())
                    ->setCreatedAt(new \DateTime(datetime: $ideaVote['created_at']))
                    ->setUser(
                        $em->getRepository(entityName: User::class)->findOneBy(criteria: ['id' => $ideaVote['voter_id']])
                    )
                    ->setUsername($ideaVote['username'])
                    ->setEmail($ideaVote['email'])
                    ->setIpAddress($ideaVote['ip_address'])
                ;

                $proposal->addCollectVote($vote);
            }
            // -----------------***************************************-------------------
            // -----------------* import ideas comments into proposal *-------------------
            // -----------------***************************************-------------------
            $ideaComments = $this->connection->fetchAllAssociative(
                query: "SELECT id,author_name,author_email,author_id,author_ip,is_enabled,is_trashed,pinned,validated,created_at,updated_at,body  FROM comment WHERE objectType = 'idea' AND idea_id = :id AND parent_id IS NULL",
                params: ['id' => $idea['id']]
            );
            foreach ($ideaComments as $ideaComment) {
                $proposalComment = (new ProposalComment())
                    ->setAuthor(
                        author: $em
                            ->getRepository(entityName: User::class)
                            ->findOneBy(criteria: ['id' => $ideaComment['author_id']])
                    )
                    ->setAuthorName(authorName: $ideaComment['author_name'])
                    ->setAuthorEmail(authorEmail: $ideaComment['author_email'])
                    ->setAuthorIp(authorIp: $ideaComment['author_ip'])
                    ->setProposal($proposal)
                    ->setIsEnabled($ideaComment['is_enabled'])
                    ->setIsTrashed($ideaComment['is_trashed'])
                    ->setPinned($ideaComment['pinned'])
                    ->setCreatedAt(new \DateTime(datetime: $ideaComment['created_at']))
                    ->setUpdatedAt(new \DateTime(datetime: $ideaComment['updated_at']))
                    ->setBody($ideaComment['body'])
                ;
                $ideaCommentAnswers = $this->connection->fetchAllAssociative(
                    query: 'SELECT author_name,author_email,author_id,author_ip,is_enabled,is_trashed,pinned,validated,created_at,updated_at,body  FROM comment WHERE parent_id = :id',
                    params: ['id' => $ideaComment['id']]
                );
                if (!empty($ideaCommentAnswers)) {
                    foreach ($ideaCommentAnswers as $ideaAnswer) {
                        $answer = (new ProposalComment())
                            ->setAuthor(
                                author: $em
                                    ->getRepository(entityName: User::class)
                                    ->findOneBy(criteria: ['id' => $ideaAnswer['author_id']])
                            )
                            ->setAuthorName(authorName: $ideaAnswer['author_name'])
                            ->setAuthorEmail(authorEmail: $ideaAnswer['author_email'])
                            ->setAuthorIp(authorIp: $ideaAnswer['author_ip'])
                            ->setProposal($proposal)
                            ->setIsEnabled($ideaAnswer['is_enabled'])
                            ->setIsTrashed($ideaAnswer['is_trashed'])
                            ->setPinned($ideaAnswer['pinned'])
                            ->setCreatedAt(new \DateTime(datetime: $ideaComment['created_at']))
                            ->setUpdatedAt(new \DateTime(datetime: $ideaComment['updated_at']))
                            ->setParent($proposalComment)
                            ->setBody($ideaComment['body'])
                        ;
                        $proposalComment->addAnswer($answer);
                    }
                }
                // -----------------********************************--------------------
                // -----------------*     import comments votes    *--------------------
                // -----------------********************************--------------------
                $ideaCommentsVotes = $this->connection->fetchAllAssociative(
                    query: "SELECT updated_at,voter_id FROM votes WHERE voteType = 'comment' AND comment_id = :id",
                    params: ['id' => $proposalComment->getId()]
                );
                foreach ($ideaCommentsVotes as $ideaCommentVote) {
                    $commentVote = (new CommentVote())
                        ->setComment(comment: $proposalComment)
                        ->setCreatedAt(createdAt: new \DateTime(datetime: $ideaCommentVote['updated_at']))
                        ->setUser(
                            author: $em
                                ->getRepository(entityName: User::class)
                                ->findOneBy(criteria: ['id' => $ideaCommentVote['voter_id']])
                        )
                    ;
                    $proposalComment->addVote($commentVote);
                }
                $proposal->addComment($proposalComment);
            }
            $em->persist(entity: $proposal);
            $progress->advance();
        }
        $em->flush();
    }

    public function createUserFromAnonymous(EntityManager $em, array $votesWithoutUser)
    {
        $output = new ConsoleOutput();
        $progress = new ProgressBar(output: $output, max: \count(value: $votesWithoutUser));
        $users = [];
        $cheaterCount = 0;
        foreach ($votesWithoutUser as $anonymous) {
            $email = trim(string: strtolower(string: (string) $anonymous['email']));
            $username = trim(string: (string) $anonymous['username']);
            $emailAlreadyUsed = $em->getRepository(entityName: User::class)->findOneBy(criteria: ['email' => $email]);
            if (!$emailAlreadyUsed && !$anonymous['voter_id'] && $email && !isset($users[$email])) {
                $users[$email]['object'] = (new User())
                    ->setEmail(email: $email)
                    ->setUsername(username: $username)
                    ->setPassword(password: '')
                ;
                $users[$email]['vote'][] = $anonymous['id'];
                $em->persist(entity: $users[$email]['object']);
            } elseif (isset($users[$email])) {
                $users[$email]['vote'][] = $anonymous['id'];
            } elseif ($emailAlreadyUsed) {
                $haveVotedBeforeSignUp = $this->connection->fetchAllAssociative(
                    query: "SELECT id FROM votes WHERE voteType = 'idea' AND email = :email",
                    params: ['email' => $emailAlreadyUsed->getEmail()]
                );

                if (!$haveVotedBeforeSignUp) {
                    $users[$email]['object'] = $emailAlreadyUsed;
                    $users[$email]['vote'][] = $anonymous['id'];
                } else {
                    ++$cheaterCount;
                }
            }
            $progress->advance();
        }
        $em->flush();
        $progress->finish();
        $this->write(message: '  -> ' . \count(value: $users) . ' users created');
        $progress = new ProgressBar(output: $output, max: \count(value: $votesWithoutUser));
        $count = 0;
        foreach ($users as $user) {
            foreach ($user['vote'] as $vote) {
                $this->connection->update(
                    table: 'votes',
                    data: ['voter_id' => $user['object']->getId()],
                    criteria: ['id' => $vote]
                );
                ++$count;
                $progress->advance();
            }
        }
        $progress->finish();
        $this->write(
            message: '  -> '
                . $count
                . ' votes without user now have one ! '
                . $cheaterCount
                . ' are double vote (one signed in, one anonymous)'
        );
    }

    public function removeIdeas()
    {
        $this->connection->executeQuery(sql: "DELETE FROM comment WHERE objectType='idea'");
        $this->connection->executeQuery(sql: "DELETE FROM votes WHERE voteType='idea'");
    }

    public function postDown(Schema $schema): void {}

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
    }
}
