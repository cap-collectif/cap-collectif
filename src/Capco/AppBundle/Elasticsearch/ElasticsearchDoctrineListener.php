<?php

namespace Capco\AppBundle\Elasticsearch;

use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Interfaces\Authorable;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\ProposalAnalyst;
use Capco\AppBundle\Entity\ProposalAssessment;
use Capco\AppBundle\Entity\ProposalDecision;
use Capco\AppBundle\Entity\ProposalDecisionMaker;
use Capco\AppBundle\Entity\ProposalSupervisor;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\UserGroup;
use Capco\AppBundle\Model\Contribution;
use Capco\AppBundle\Repository\AbstractResponseRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Resolver\EntityChangeSetResolver;
use Doctrine\Common\EventSubscriber;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\Event\LifecycleEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;

/**
 *  Listen any persist, update or delete operations happening in Doctrine, in order to:
 * - Index any created or updated object
 * - Re-index related author / step / project, to update counters.
 * - De-index any deleted object.
 *
 * All indexations are added to a RabbitMQ queue, because doing all of this synchronously
 * would be very expensive.
 */
class ElasticsearchDoctrineListener implements EventSubscriber
{
    private const BULK_SIZE = 200;

    public function __construct(
        private readonly ElasticsearchRabbitMQListener $elasticsearchRabbitMQListener,
        private readonly LoggerInterface $logger,
        private readonly AbstractResponseRepository $responseRepository,
        private readonly ProposalRepository $proposalRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly OpinionRepository $opinionRepository,
        private readonly EntityChangeSetResolver $changeSetResolver
    ) {}

    public function getSubscribedEvents(): array
    {
        return [Events::postPersist, Events::postUpdate, Events::preRemove];
    }

    public function postPersist(LifecycleEventArgs $args): void
    {
        $this->process(entity: $args->getObject());
    }

    public function postUpdate(LifecycleEventArgs $args): void
    {
        $this->process(entity: $args->getObject());
    }

    public function preRemove(LifecycleEventArgs $args): void
    {
        $this->process(entity: $args->getObject());
    }

    public function handleEvent(LifecycleEventArgs $args): void
    {
        $this->process(entity: $args->getObject());
    }

    public function addToMessageStack(IndexableInterface $entity): void
    {
        $body = json_encode(value: [
            'class' => ClassUtils::getClass(object: $entity),
            'id' => $entity->getId(),
        ]);
        $this->logger->info(
            message: '[elastic_search_doctrine_listener] Adding new message to stack ' . $body
        );

        // We cannot dynamically call static methods with phpspec, so we hardcode the priority to 1.
        if (str_contains(haystack: $entity::class, needle: 'Double')) {
            $priority = 1;
        } else {
            $priority = $entity::getElasticsearchPriority();
        }
        $this->elasticsearchRabbitMQListener->addToMessageStack(message: new Message(body: $body), priority: $priority);
    }

    public function process($entity, bool $indexAuthor = true, bool $skipProcess = false): void
    {
        if ($entity instanceof IndexableInterface) {
            $this->addToMessageStack(entity: $entity);
        }
        if (
            $indexAuthor
            && ($entity instanceof Authorable
                || ($entity instanceof Contribution && method_exists(object_or_class: $entity, method: 'getAuthor')))
            && $entity->getAuthor()
            && $entity->getAuthor() instanceof IndexableInterface
        ) {
            $this->addToMessageStack(entity: $entity->getAuthor());
        }
        if (
            $entity instanceof ProposalAnalyst
            || $entity instanceof ProposalDecisionMaker
            || $entity instanceof ProposalSupervisor
            || $entity instanceof ProposalAssessment
            || $entity instanceof ProposalDecision
            || $entity instanceof ProposalAnalysis
        ) {
            $this->process(entity: $entity->getProposal(), indexAuthor: false);
        }
        if ($entity instanceof Comment && $entity->getRelatedObject()) {
            $this->process(entity: $entity->getRelatedObject(), indexAuthor: false, skipProcess: true);
        }
        if ($entity instanceof AbstractVote && $entity->getRelated()) {
            if ($entity->getRelated() instanceof Proposal) {
                $this->process(entity: $entity->getRelated(), indexAuthor: false, skipProcess: true);
            } else {
                $this->process(entity: $entity->getRelated(), indexAuthor: false);
            }
        }
        if ($entity instanceof AbstractVote && $entity->getParticipant()) {
            $this->addToMessageStack(entity: $entity->getParticipant());
        }
        if ($entity instanceof Event && $entity->getProjects()->count() > 0) {
            foreach ($entity->getProjects() as $project) {
                $this->process(entity: $project, indexAuthor: false);
            }
        }
        if (!$skipProcess && $entity instanceof Proposal) {
            if (($comments = $entity->getComments()) && $comments->count() > 0) {
                foreach ($comments as $comment) {
                    $this->process(entity: $comment, indexAuthor: false);
                }
            }

            $offset = 0;

            do {
                $selectionVotes = $this->proposalSelectionVoteRepository
                    ->getVotesForProposal(proposal: $entity, limit: self::BULK_SIZE, offset: $offset)
                ;

                /** @var AbstractVote $vote */
                foreach ($selectionVotes as $vote) {
                    $this->process(entity: $vote, indexAuthor: false);
                }
                $offset += self::BULK_SIZE;
            } while (!empty($selectionVotes));

            $offset = 0;

            do {
                $collectVotes = $this->proposalCollectVoteRepository
                    ->getVotesForProposal(proposal: $entity, limit: self::BULK_SIZE, offset: $offset)
                ;

                /** @var AbstractVote $vote */
                foreach ($collectVotes as $vote) {
                    $this->process(entity: $vote, indexAuthor: false);
                }
                $offset += self::BULK_SIZE;
            } while (!empty($collectVotes));
        }

        if ($entity instanceof Reply) {
            $responses = $this->responseRepository->getByReply(reply: $entity);
            if (\count(value: $responses) > 0) {
                foreach ($responses as $response) {
                    $this->process(entity: $response, indexAuthor: false);
                }
            }
            if ($entity->getParticipant()) {
                $this->addToMessageStack(entity: $entity->getParticipant());
            }
        }

        if ($entity instanceof Project) {
            $entityChangeSet = $this->changeSetResolver->getEntityChangeSet(entity: $entity);
            // When visibility changes on project, all sub-data recursively (proposals, opinions, ...)
            // must be reindexed to be accordingly visible/invisible in front office.
            if (
                \array_key_exists(key: 'visibility', array: $entityChangeSet)
                || \array_key_exists(key: 'projectDistrictPositioners', array: $entityChangeSet)
            ) {
                $offset = 0;
                do {
                    $proposals = $this->proposalRepository->getProposalsByProject(projectId: $entity->getId(), limit: self::BULK_SIZE, offset: $offset);

                    /** @var Proposal $proposal */
                    foreach ($proposals as $proposal) {
                        $this->process(entity: $proposal, indexAuthor: false);
                    }
                    $offset += self::BULK_SIZE;
                } while (!empty($proposals));

                $offset = 0;
                do {
                    $opinions = $this->opinionRepository->getOpinionsByProject(projectId: $entity->getId(), limit: self::BULK_SIZE, offset: $offset);

                    /** @var Opinion $opinion */
                    foreach ($opinions as $opinion) {
                        $this->process(entity: $opinion, indexAuthor: false);
                    }
                    $offset += self::BULK_SIZE;
                } while (!empty($opinions));
            }
        }

        if ($entity instanceof UserGroup) {
            $projects = $entity->getGroup()->getProjectsVisibleByTheGroup();
            foreach ($projects as $project) {
                $this->process(entity: $project, indexAuthor: false);
            }
        }
    }
}
