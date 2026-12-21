<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\GraphQL\Error\BaseProposalError;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Helper\ResponsesFormatter;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Service\MediaAccessResolver;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Psr\Log\LoggerInterface;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;

class UpdateProposalIllustrationMutation extends CreateProposalMutation
{
    use MutationTrait;
    use ResolverTrait;

    final public const MEDIA_NOT_FOUND = 'MEDIA_NOT_FOUND';

    public function __construct(
        LoggerInterface $logger,
        GlobalIdResolver $globalidResolver,
        EntityManagerInterface $em,
        FormFactoryInterface $formFactory,
        ProposalFormRepository $proposalFormRepository,
        RedisStorageHelper $redisStorageHelper,
        ProposalFormProposalsDataLoader $proposalFormProposalsDataLoader,
        Indexer $indexer,
        Manager $toggleManager,
        ResponsesFormatter $responsesFormatter,
        ProposalRepository $proposalRepository,
        Publisher $publisher,
        private readonly MediaRepository $mediaRepository,
        ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver,
        ViewerIsMeetingRequirementsResolver $viewerIsMeetingRequirementsResolver,
        ParticipantHelper $participantHelper,
        ParticipantRepository $participantRepository,
        ProjectParticipantsTotalCountCacheHandler $participantsTotalCountCacheHandler,
        TokenGeneratorInterface $tokenGenerator,
        private readonly MediaAccessResolver $mediaAccess
    ) {
        parent::__construct(
            logger: $logger,
            globalIdResolver: $globalidResolver,
            em: $em,
            formFactory: $formFactory,
            proposalFormRepository: $proposalFormRepository,
            redisStorageHelper: $redisStorageHelper,
            proposalFormProposalsDataLoader: $proposalFormProposalsDataLoader,
            indexer: $indexer,
            toggleManager: $toggleManager,
            responsesFormatter: $responsesFormatter,
            proposalRepository: $proposalRepository,
            publisher: $publisher,
            participantIsMeetingRequirementsResolver: $participantIsMeetingRequirementsResolver,
            viewerIsMeetingRequirementsResolver: $viewerIsMeetingRequirementsResolver,
            participantHelper: $participantHelper,
            participantRepository: $participantRepository,
            participantsTotalCountCacheHandler: $participantsTotalCountCacheHandler,
            tokenGenerator: $tokenGenerator
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, ?User $user = null): array
    {
        $this->formatInput(input: $input);

        try {
            $viewer = $this->preventNullableViewer(viewer: $user);
            $proposal = $this->getProposal(input: $input, viewer: $viewer);
            $this->updateProposalIllustration(input: $input, proposal: $proposal, viewer: $user);

            return ['proposal' => $proposal, 'errorCode' => null];
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }
    }

    private function getProposal(Arg $input, User $viewer): Proposal
    {
        $proposalId = $input->offsetGet(offset: 'proposalId');
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $viewer);
        if (!$proposal || !$proposal instanceof Proposal) {
            $this->logger->error(message: 'Unknown proposal with id: ' . $proposalId);

            throw new UserError(message: BaseProposalError::PROPOSAL_NOT_FOUND);
        }

        if (!$proposal->isUserAuthor(user: $viewer) && !$viewer->isAdmin()) {
            throw new UserError(message: BaseProposalError::ACCESS_DENIED);
        }

        return $proposal;
    }

    private function updateProposalIllustration(Arg $input, Proposal $proposal, ?User $viewer): void
    {
        $values = $input->getArrayCopy();
        $media = null;
        if (
            !empty($values['media'])
            && !($media = $this->mediaRepository->find(id: $values['media']))
        ) {
            throw new UserError(message: self::MEDIA_NOT_FOUND);
        }

        if ($media && !$this->mediaAccess->canView(media: $media, viewer: $viewer)) {
            throw new UserError(message: BaseProposalError::ACCESS_DENIED);
        }
        $proposal->setMedia(media: $media);
        $this->em->flush();
    }
}
