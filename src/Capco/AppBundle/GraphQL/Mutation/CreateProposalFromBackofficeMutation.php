<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Form\ProposalAdminType;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Helper\ResponsesFormatter;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;
use Psr\Log\LoggerInterface;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;

class CreateProposalFromBackofficeMutation extends CreateProposalMutation
{
    use MutationTrait;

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
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver,
        ViewerIsMeetingRequirementsResolver $viewerIsMeetingRequirementsResolver,
        ParticipantHelper $participantHelper,
        ParticipantRepository $participantRepository,
        ProjectParticipantsTotalCountCacheHandler $participantsTotalCountCacheHandler,
        TokenGeneratorInterface $tokenGenerator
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
     * @return array<string, Proposal>
     */
    public function __invoke(Argument $input, ?User $user = null): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();
        $proposalForm = $this->getProposalForm(values: $values, contributor: $user);
        unset($values['proposalFormId']); // This only useful to retrieve the proposalForm
        $author = $this->globalIdResolver->resolve(uuidOrGlobalId: $values['author'], userOrAnon: $user);
        unset($values['author']);

        $proposal = $this->createAndIndexProposal(
            values: $values,
            proposalForm: $proposalForm,
            draft: false,
            formType: ProposalAdminType::class,
            contributor: $author
        );

        $this->em->flush();
        if ($proposal->requiresPriorModeration()) {
            // The Doctrine listener derives this flag from the step on the initial persist.
            // Back Office proposals are deliberately published directly.
            $proposal->setRequiresPriorModeration(requiresPriorModeration: false);
            $proposal->setPublishedAt(
                publishedAt: isset($values['publishedAt'])
                    ? new \DateTime(datetime: $values['publishedAt'])
                    : new \DateTime()
            );
            $this->em->flush();
        }
        $this->indexProposal(proposal: $proposal, proposalForm: $proposalForm);

        return ['proposal' => $proposal];
    }

    public function isGranted(User $viewer, string $proposalFormId): bool
    {
        $project = $this->getProposalForm(
            values: ['proposalFormId' => $proposalFormId],
            contributor: $viewer
        )->getProject();
        if ($project) {
            return $this->authorizationChecker->isGranted(
                ProjectVoter::CREATE_PROPOSAL_FROM_BO,
                $project
            );
        }

        return false;
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function getProposalForm(array $values, ?ContributorInterface $contributor = null): ProposalForm
    {
        if ($contributor instanceof Participant) {
            throw new UserError(message: 'Participants cannot create proposals from back office');
        }

        /** @var ProposalForm $proposalForm */
        $proposalForm = $this->proposalFormRepository->find(id: $values['proposalFormId']);
        if (!$proposalForm) {
            $error = sprintf('Unknown proposalForm with id "%s"', $values['proposalFormId']);
            $this->logger->error(message: $error);

            throw new UserError(message: $error);
        }

        return $proposalForm;
    }
}
