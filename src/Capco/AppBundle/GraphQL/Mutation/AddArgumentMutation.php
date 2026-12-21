<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Form\ArgumentType;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Requirement\StepRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Model\Argumentable;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Maximal\Emoji\Detector;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;

class AddArgumentMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly OpinionRepository $opinionRepo,
        private readonly OpinionVersionRepository $versionRepo,
        private readonly RedisStorageHelper $redisStorage,
        private readonly Publisher $publisher,
        private readonly ArgumentRepository $argumentRepo,
        private readonly LoggerInterface $logger,
        private readonly StepRequirementsResolver $stepRequirementsResolver
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $author): array
    {
        $this->formatInput(input: $input);
        $argumentableId = GlobalId::fromGlobalId(globalId: $input->offsetGet(offset: 'argumentableId'))['id'];
        $argumentable = $this->versionRepo->find(id: $argumentableId);

        if (!$argumentable) {
            /** @var Opinion $argumentable */
            $argumentable = $this->opinionRepo->find(id: $argumentableId);
        }

        if (!$argumentable || !$argumentable instanceof Argumentable) {
            $this->logger->error(message: 'Unknown argumentable with id: ' . $argumentableId);
            $error = ['message' => 'Unknown argumentable.'];

            return ['argument' => null, 'argumentEdge' => null, 'userErrors' => [$error]];
        }

        if (!$argumentable->canContribute(user: $author)) {
            $this->logger->error(
                message: 'Can\'t add an argument to an uncontribuable argumentable with id: '
                    . $argumentableId
            );
            $error = ['message' => 'Can\'t add an argument to an uncontribuable argumentable.'];

            return ['argument' => null, 'argumentEdge' => null, 'userErrors' => [$error]];
        }

        if (0 === $argumentable->getOpinionType()->getCommentSystem()) {
            $this->logger->error(message: 'Can\'t add argument to this opinion type.');
            $error = ['message' => "Can't add argument to this opinion type."];

            return ['argument' => null, 'argumentEdge' => null, 'userErrors' => [$error]];
        }

        $step = $argumentable->getStep();

        if (
            $step
            && !$this->stepRequirementsResolver->viewerMeetsTheRequirementsResolver(user: $author, step: $step)
        ) {
            $this->logger->error(message: 'You dont meets all the requirements.');
            $error = ['message' => 'You dont meets all the requirements.'];

            return ['argument' => null, 'argumentEdge' => null, 'userErrors' => [$error]];
        }

        if (\count(value: $this->argumentRepo->findCreatedSinceIntervalByAuthor(author: $author, interval: 'PT1M')) >= 2) {
            $this->logger->error(message: 'You contributed too many times.');
            $error = ['message' => 'You contributed too many times.'];

            return ['argument' => null, 'argumentEdge' => null, 'userErrors' => [$error]];
        }

        $argument = (new Argument())->setAuthor(author: $author);
        if ($argumentable instanceof Opinion) {
            $argument->setOpinion(opinion: $argumentable);
        }
        if ($argumentable instanceof OpinionVersion) {
            $argument->setOpinionVersion(opinionVersion: $argumentable);
        }

        $values = $input->getArrayCopy();
        unset($values['argumentableId']);
        $form = $this->formFactory->create(type: ArgumentType::class, data: $argument);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }

        $argument->setBody(body: $this->removeEmojis(body: $argument->getBody()));

        $this->em->persist($argument);
        $this->em->flush();

        $this->redisStorage->recomputeUserCounters(user: $author);
        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::ARGUMENT_CREATE,
            message: new Message(body: json_encode(value: ['argumentId' => $argument->getId()]))
        );

        $totalCount = 0;
        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: $totalCount), node: $argument);

        return ['argument' => $argument, 'argumentEdge' => $edge, 'userErrors' => []];
    }

    private function removeEmojis(string $body): string
    {
        if (!Detector::containsEmoji(string: $body)) {
            return $body;
        }

        return Detector::removeEmoji(string: $body);
    }
}
