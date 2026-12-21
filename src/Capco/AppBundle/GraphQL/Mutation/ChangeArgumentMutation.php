<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Form\ArgumentType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;

class ChangeArgumentMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly ArgumentRepository $argumentRepo,
        private readonly RedisStorageHelper $redisStorage,
        private readonly Publisher $publisher,
        private readonly Indexer $indexer
    ) {}

    /**
     * @return array<string, Argument>
     */
    public function __invoke(Arg $input, User $user): array
    {
        $this->formatInput(input: $input);
        $argumentGlobalId = $input->offsetGet(offset: 'argumentId');
        $argumentId = GlobalId::fromGlobalId(globalId: $argumentGlobalId)['id'];
        $argument = $this->argumentRepo->find(id: $argumentId);

        if (!$argument) {
            throw new UserError(message: 'Unknown argument with id: ' . $argumentId);
        }

        if ($user !== $argument->getAuthor()) {
            throw new UserError(message: "Can't update the argument of someone else.");
        }

        if (!$argument->canContribute($user)) {
            throw new UserError(message: "Can't update uncontributable argument.");
        }

        $values = $input->getArrayCopy();
        unset($values['argumentId']);

        $form = $this->formFactory->create(type: ArgumentType::class, data: $argument);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }

        $argument = $this->resetVotes(argument: $argument);

        $this->em->flush();
        $this->indexer->finishBulk();

        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::ARGUMENT_UPDATE,
            message: new Message(body: json_encode(value: ['argumentId' => $argument->getId()]))
        );

        return ['argument' => $argument];
    }

    private function resetVotes(Argument $argument): Argument
    {
        foreach ($argument->getVotes() as $vote) {
            $this->indexer->remove(entityFQN: ClassUtils::getClass(object: $vote), identifier: $vote->getId());
        }
        $argument->resetVotes();

        return $argument;
    }
}
