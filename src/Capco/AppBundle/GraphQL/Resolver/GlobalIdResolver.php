<?php

namespace Capco\AppBundle\GraphQL\Resolver;

use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Interfaces\ViewerPermissionInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\SmsCredit;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\Model\ModerableInterface;
use Capco\AppBundle\Repository\AbstractQuestionRepository;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\AppBundle\Repository\CommentRepository;
use Capco\AppBundle\Repository\Debate\DebateAnonymousArgumentRepository;
use Capco\AppBundle\Repository\DebateArgumentRepository;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\AppBundle\Repository\GlobalDistrictRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionTypeRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalDistrictRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\ProposalRevisionRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\AppBundle\Repository\SectionCarrouselElementRepository;
use Capco\AppBundle\Repository\SourceRepository;
use Capco\AppBundle\Repository\UserGroupRepository;
use Capco\AppBundle\Repository\ValueResponseRepository;
use Capco\AppBundle\Security\EmailingCampaignVoter;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ParticipationWorkflow\ParticipationCookieManager;
use Capco\Manager\RepositoryManager;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class GlobalIdResolver
{
    private const AVAILABLE_TYPES = [
        'Post',
        'Event',
        'User',
        'UserType',
        'Questionnaire',
        'Consultation',
        'Requirement',
        'ConsultationStep',
        'OtherStep',
        'QuestionnaireStep',
        'AbstractStep',
        'PresentationStep',
        'CollectStep',
        'SelectionStep',
        'RankingStep',
        'DebateStep',
        'Proposal',
        'ProposalRevision',
        'ProposalAnalysis',
        'Debate',
        'DebateOpinion',
        'DebateArgument',
        'DebateArticle',
        'SmsOrder',
        SmsCredit::RELAY_NODE_TYPE,
        'Question',
        'QuestionChoice',
        'Reply',
        'ContactForm',
        'Project',
        'ProjectTab',
        'Oauth2SSOConfiguration',
        'FranceConnectSSOConfiguration',
        'CASSSOConfiguration',
        'Comment',
        'Source',
        'Argument',
        'Opinion',
        'Version',
        'CustomCodeVersion',
        'UserInvite',
        'MailingList',
        'EmailingCampaign',
        'OfficialResponse',
        'Group',
        'ValueResponse',
        'MediaResponse',
        'District',
        'Organization',
        'PendingOrganizationInvitation',
        'Participant',
        'Mediator',
        'Contributor',
        'SectionCarrouselElement',
        'Media',
        'VocalContribution',
        'AbstractVote',
        'HttpRedirect',
        'SocialNetwork',
        'FooterSocialNetwork',
    ];

    private const LEGACY_REPOSITORY = [
        OpinionRepository::class,
        OpinionVersionRepository::class,
        OpinionTypeRepository::class,
        ProposalFormRepository::class,
        AbstractStepRepository::class,
        ArgumentRepository::class,
        FollowerRepository::class,
        ProposalRevisionRepository::class,
        UserGroupRepository::class,
        ValueResponseRepository::class,
        ProposalRepository::class,
        AbstractQuestionRepository::class,
        ReplyRepository::class,
        GlobalDistrictRepository::class,
        ProposalDistrictRepository::class,
    ];

    private const LEGACY_NUMERICAL_ID_REPOSITORY = [
        ProposalSelectionVoteRepository::class,
        ProposalCollectVoteRepository::class,
    ];

    // since we are calling all repositories it is easier to directly inject the container instead of injecting all repositories one by one.
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $entityManager,
        private readonly RepositoryManager $repositoryManager,
        private readonly RequestStack $requestStack,
        private readonly ParticipantHelper $participantHelper,
        private readonly QuestionnaireResultsAccessResolver $resultsAccess
    ) {}

    public function resolve(string $uuidOrGlobalId, $userOrAnon = null, ?\ArrayObject $context = null)
    {
        $skipVerification
            = $context
            && $context->offsetExists(key: 'disable_acl')
            && true === $context->offsetGet(key: 'disable_acl');

        if (empty($uuidOrGlobalId)) {
            return null;
        }

        $user = null;
        $participant = null;

        if ($userOrAnon instanceof User) {
            $user = $userOrAnon;
        } elseif ($userOrAnon instanceof Participant) {
            $participant = $userOrAnon;
        }

        if ($user && $user->isProjectAdmin()) {
            // If user is an admin, we allow to retrieve softdeleted nodes
            if ($this->entityManager->getFilters()->isEnabled(name: 'softdeleted')) {
                $this->entityManager->getFilters()->disable(name: 'softdeleted');
            }
        }

        $filters = $this->entityManager->getFilters();
        $wasEnabled = $filters->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME);
        if ($wasEnabled) {
            $filters->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        try {
            $decodeGlobalId = self::getDecodedId(uuidOrGlobalId: $uuidOrGlobalId);
            $node = $this->getNode(decodeGlobalId: $decodeGlobalId, uuidGlobalId: $uuidOrGlobalId);

            return $this->viewerCanSee(node: $node, user: $user, skipVerification: $skipVerification, participant: $participant, context: $context) ? $node : null;
        } finally {
            if ($wasEnabled) {
                $filters->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);
            }
        }
    }

    public function resolveTypeByIds(
        array $uuidOrGlobalIds,
        $userOrAnon,
        string $type,
        ?\ArrayObject $context = null
    ) {
        $skipVerification
            = $context
            && $context->offsetExists(key: 'disable_acl')
            && true === $context->offsetGet(key: 'disable_acl');

        $user = null;
        if (empty($uuidOrGlobalIds)) {
            return null;
        }

        if ($userOrAnon instanceof User) {
            $user = $userOrAnon;
        }

        $filters = $this->entityManager->getFilters();
        $softDeletedWasEnabled = $user && $user->isAdmin() && $filters->isEnabled(name: 'softdeleted');
        $completionWasEnabled = $filters->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME);

        try {
            if ($softDeletedWasEnabled) {
                $filters->disable(name: 'softdeleted');
            }
            if ($completionWasEnabled) {
                $filters->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
            }

            $decodeGlobalIds = [];
            foreach ($uuidOrGlobalIds as $uuidOrGlobalId) {
                // We try to decode the global id
                $decodeGlobalIds[] = self::getDecodedId(uuidOrGlobalId: $uuidOrGlobalId);
            }
            $uuids = [];
            foreach ($decodeGlobalIds as $decodeGlobalId) {
                if (\is_array(value: $decodeGlobalId)) {
                    if ($type !== $decodeGlobalId['type']) {
                        return null;
                    }
                    $uuids[] = $decodeGlobalId['id'];
                }
            }
            if (!empty($uuids)) {
                if (\count(value: $uuids) !== \count(value: $uuidOrGlobalIds)) {
                    return null;
                }
                $node = null;

                switch ($type) {
                    case 'Proposal':
                        $node = $this->container->get(id: ProposalRepository::class)->findById($uuids);

                        break;

                    case 'User':
                        $node = $this->container->get(id: UserRepository::class)->findById($uuids);

                        break;

                    default:
                        break;
                }
                if (!$node) {
                    $error = 'Could not resolve node with globalIds ' . var_export(value: $uuids, return: true);
                    $this->logger->warning(message: $error);

                    return null;
                }

                if (\count(value: $node) !== \count(value: array_unique(array: $uuids))) {
                    return null;
                }

                foreach ($node as $item) {
                    if (!$this->viewerCanSee(node: $item, user: $user, skipVerification: $skipVerification, participant: null, context: $context)) {
                        return null;
                    }
                }

                return $node;
            }
            $uuids = $decodeGlobalIds;
            $node = match ($type) {
                'Proposal' => $this->container->get(id: ProposalRepository::class)->findById($uuids),
                'User' => $this->container->get(id: UserRepository::class)->findById($uuids),
                default => null,
            };

            if (!$node) {
                $error = 'Could not resolve node with uuids ' . var_export(value: $uuids, return: true);
                $this->logger->warning(message: $error);

                return null;
            }
            if (\count(value: $node) !== \count(value: array_unique(array: $uuids))) {
                return null;
            }

            foreach ($node as $item) {
                if (!$this->viewerCanSee(node: $item, user: $user, skipVerification: $skipVerification, participant: null, context: $context)) {
                    return null;
                }
            }

            return $node;
        } finally {
            if ($completionWasEnabled) {
                $filters->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);
            }
            if ($softDeletedWasEnabled) {
                $filters->enable(name: 'softdeleted');
            }
        }
    }

    public static function getDecodedId(string $uuidOrGlobalId, bool $returnId = false)
    {
        // We try to decode the global id
        $decodeGlobalId = GlobalId::fromGlobalId(globalId: $uuidOrGlobalId);
        if (
            isset($decodeGlobalId['type'], $decodeGlobalId['id'])
            && null !== $decodeGlobalId['id']
        ) {
            return $returnId ? $decodeGlobalId['id'] : $decodeGlobalId;
        }

        return $uuidOrGlobalId;
    }

    /**
     * Assert that a decoded Global ID matches the expected type and existing node identity.
     * Do not apply viewer permissions or change Doctrine filters.
     *
     * @param array{type: string, id: string} $decodedId
     * @param class-string                    $expectedClass
     *
     * @throws \InvalidArgumentException When the Global ID does not match the expected class or node
     */
    public function assertGlobalIdMatchesClass(array $decodedId, string $expectedClass): void
    {
        $this->resolveGlobalIdForClass(decodedId: $decodedId, expectedClass: $expectedClass);
    }

    /**
     * Resolve a decoded Global ID for the expected class, returning null when its node no longer exists.
     * Do not apply viewer permissions or change Doctrine filters.
     *
     * @param array{type: string, id: string} $decodedId
     * @param class-string                    $expectedClass
     *
     * @throws \InvalidArgumentException When the Global ID does not match the expected class or node
     */
    public function resolveGlobalIdForClass(array $decodedId, string $expectedClass): ?object
    {
        $compatible = false;
        foreach ($this->getRepositoriesForType(type: $decodedId['type']) as $repository) {
            $nodeClass = $repository->getClassName();
            if (is_a(object_or_class: $nodeClass, class: $expectedClass, allow_string: true) || is_a(object_or_class: $expectedClass, class: $nodeClass, allow_string: true)) {
                $compatible = true;

                break;
            }
        }
        if (!$compatible) {
            throw new \InvalidArgumentException(message: sprintf('Global ID type "%s" does not match expected class "%s".', $decodedId['type'], $expectedClass));
        }

        $entity = $this->entityManager->getRepository($expectedClass)->find(id: $decodedId['id']);
        if (null !== $entity && $this->getGraphQLId(decodeGlobalId: $decodedId) !== $entity) {
            throw new \InvalidArgumentException(message: sprintf('Global ID type "%s" does not match the requested "%s" object with ID "%s".', $decodedId['type'], $expectedClass, $decodedId['id']));
        }

        return $entity;
    }

    public function resolveByModerationToken(string $token): ModerableInterface
    {
        $moderableRepositories = [
            OpinionRepository::class,
            OpinionVersionRepository::class,
            ArgumentRepository::class,
            CommentRepository::class,
            ProposalRepository::class,
            SourceRepository::class,
            DebateArgumentRepository::class,
        ];

        foreach ($moderableRepositories as $repository) {
            $node = $this->container->get(id: $repository)->findOneByModerationToken($token);
            if ($node) {
                return $node;
            }
        }

        $this->logger->warning(message: __METHOD__ . ' : Unknown moderation_token: ' . $token);

        throw new NotFoundHttpException();
    }

    private function viewerCanSee($node, ?User $user, bool $skipVerification, ?Participant $participant = null, ?\ArrayObject $context = null): bool
    {
        if ($skipVerification) {
            return true;
        }
        if ($node instanceof Reply) {
            return $this->resultsAccess->canViewReply(reply: $node, viewer: $user, context: $context, participant: $participant);
        }
        if ($node instanceof AbstractResponse) {
            return $this->resultsAccess->canViewResponse(response: $node, viewer: $user, context: $context);
        }

        $projectContributionClass = [
            Project::class,
            Proposal::class,
            Comment::class,
            Argument::class,
            Source::class,
            Post::class,
            ProposalForm::class,
            Event::class,
            AbstractStep::class,
        ];

        foreach ($projectContributionClass as $object) {
            if ($node instanceof Proposal) {
                return $node->viewerCanSee(viewer: $user) || $this->participantCanSeeProposal(proposal: $node, user: $user);
            }
            if ($node instanceof $object) {
                // @phpstan-ignore capcoStyle.namedArguments (Post and Event do not declare a user parameter.)
                return $node->canDisplay($user);
            }
        }

        if ($node instanceof ViewerPermissionInterface) {
            return $node->viewerCanSee(user: $user);
        }

        if ($node instanceof EmailingCampaign) {
            return EmailingCampaignVoter::viewerCanView(emailingCampaign: $node, viewer: $user);
        }

        return true;
    }

    private function participantCanSeeProposal(Proposal $proposal, ?User $user): bool
    {
        if ($user || $proposal->isDeleted() || !$proposal->getParticipant()) {
            return false;
        }

        $participantToken = $this->requestStack
            ->getCurrentRequest()
            ?->cookies
            ->get(key: ParticipationCookieManager::PARTICIPANT_COOKIE)
        ;

        if (!$participantToken) {
            return false;
        }

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $participantToken);
        } catch (ParticipantNotFoundException) {
            return false;
        }

        return $participant?->getId() === $proposal->getParticipant()->getId();
    }

    /**
     * @param array{type: string, id: string}|string $decodeGlobalId
     */
    private function getNode(array|string $decodeGlobalId, string $uuidGlobalId)
    {
        if (
            \is_array(value: $decodeGlobalId)
            && isset($decodeGlobalId['type'], $decodeGlobalId['id'])
            && \in_array(needle: $decodeGlobalId['type'], haystack: self::AVAILABLE_TYPES, strict: true)
        ) {
            $node = $this->getGraphQLId(decodeGlobalId: $decodeGlobalId);

            if (!$node) {
                $error = 'Could not resolve node with globalId ' . $decodeGlobalId['id'];
                $this->logger->warning(message: $error);

                return null;
            }

            return $node;
        }

        return $this->getLegacyId(uuid: $uuidGlobalId);
    }

    /**
     * @param array{type: string, id: string}|string $decodeGlobalId
     */
    private function getGraphQLId(array|string $decodeGlobalId): ?object
    {
        foreach ($this->getRepositoriesForType(type: $decodeGlobalId['type']) as $repository) {
            $node = $repository->find(id: $decodeGlobalId['id']);
            if (null !== $node) {
                return $node;
            }
        }

        return null;
    }

    /**
     * @return iterable<EntityRepository>
     */
    private function getRepositoriesForType(string $type): iterable
    {
        $repository = $this->repositoryManager->get(className: 'VersionVote' === $type ? 'OpinionVersionVote' : $type);

        if (is_subclass_of(object_or_class: $repository, class: AbstractStepRepository::class)) {
            $stepRepository = $this->container->get(id: AbstractStepRepository::class);
            \assert(assertion: $stepRepository instanceof EntityRepository);

            yield $stepRepository;

            return;
        }

        $repositoryClasses = match ($type) {
            'DebateArgument' => [DebateArgumentRepository::class, DebateAnonymousArgumentRepository::class],
            'Question' => [AbstractQuestionRepository::class],
            'District' => [ProposalDistrictRepository::class, GlobalDistrictRepository::class],
            'Contributor' => [UserRepository::class, ParticipantRepository::class],
            'SectionCarrouselElement' => [SectionCarrouselElementRepository::class],
            'Version' => [OpinionVersionRepository::class],
            default => [],
        };
        if ([] !== $repositoryClasses) {
            foreach ($repositoryClasses as $repositoryClass) {
                $customRepository = $this->container->get(id: $repositoryClass);
                \assert(assertion: $customRepository instanceof EntityRepository);

                yield $customRepository;
            }
        } elseif (null !== $repository) {
            yield $repository;
        }
    }

    private function getLegacyId(string $uuid)
    {
        $node = null;

        foreach (self::LEGACY_REPOSITORY as $repository) {
            $node = $this->container->get(id: $repository)->find($uuid);

            if ($node) {
                return $node;
            }
        }

        foreach (self::LEGACY_NUMERICAL_ID_REPOSITORY as $repository) {
            if ($uuid == (int) $uuid) {
                $node = $this->container->get(id: $repository)->find($uuid);
            }

            if ($node) {
                return $node;
            }
        }

        $error = "Could not resolve node with uuid {$uuid}";
        $this->logger->warning(message: $error);

        return null;
    }
}
