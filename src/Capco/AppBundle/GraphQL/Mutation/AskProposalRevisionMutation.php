<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalRevision;
use Capco\AppBundle\Enum\ProposalStatementErrorCode;
use Capco\AppBundle\Form\ProposalRevisionType;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class AskProposalRevisionMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly ConnectionBuilderInterface $builder,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger,
        private readonly Publisher $publisher,
        private readonly Indexer $indexer
    ) {}

    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $this->preventNullableViewer(viewer: $viewer);

        $proposalId = $input->offsetGet(offset: 'proposalId');

        /** @var Proposal $proposal */
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $viewer);

        if (!$proposal) {
            $this->logger->error(message: 'Unknown proposal with id: ' . $proposalId);

            return $this->generateErrorPayload(errorCode: ProposalStatementErrorCode::NON_EXISTING_PROPOSAL);
        }

        if (null === $proposal->getAuthor()?->getEmail()) {
            return $this->generateErrorPayload(errorCode: ProposalStatementErrorCode::PROPOSAL_AUTHOR_HAS_NO_EMAIL);
        }

        $proposalRevision = new ProposalRevision();
        $proposalRevision->setProposal(proposal: $proposal)->setAuthor(author: $viewer);
        $proposal->addRevision(revision: $proposalRevision);
        $values = $input->getArrayCopy();
        unset($values['proposalId']);

        $form = $this->formFactory->create(type: ProposalRevisionType::class, data: $proposalRevision);
        $form->submit(submittedData: $values, clearMissing: false);
        if (!$form->isValid()) {
            $this->logger->error(message: 'Invalid `ProposalRevisionType` form data.', context: [
                'errors' => GraphQLException::getPlainErrors(form: $form),
            ]);

            return $this->generateErrorPayload(errorCode: ProposalStatementErrorCode::INVALID_FORM);
        }

        $this->em->flush();
        $message = [
            'proposalRevisionId' => $proposalRevision->getId(),
            'proposalId' => $proposalRevision->getProposal()->getId(),
        ];
        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::PROPOSAL_REVISION,
            message: new Message(body: json_encode(value: $message))
        );

        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $proposal), identifier: $proposal->getId());
        $this->indexer->finishBulk();

        return ['proposal' => $proposal, 'errorCode' => null];
    }

    /**
     * @return array{proposal: null, errorCode: string}
     */
    private function generateErrorPayload(string $errorCode): array
    {
        return ['proposal' => null, 'errorCode' => $errorCode];
    }
}
