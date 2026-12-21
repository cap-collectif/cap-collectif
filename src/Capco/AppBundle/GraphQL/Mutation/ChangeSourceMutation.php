<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Form\ApiSourceType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SourceRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Form\FormFactoryInterface;

class ChangeSourceMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly SourceRepository $sourceRepo,
        private readonly Indexer $indexer
    ) {}

    /**
     * @return array<string, Source>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $sourceId = GlobalId::fromGlobalId(globalId: $input->offsetGet(offset: 'sourceId'))['id'];

        /** @var Source $source */
        $source = $this->sourceRepo->find(id: $sourceId);

        if (!$source) {
            throw new UserError(message: "Unknown source with id: {$sourceId}");
        }

        if ($viewer !== $source->getAuthor()) {
            throw new UserError(message: "Can't update the source of someone else.");
        }

        if (!$source->canContribute(user: $viewer)) {
            throw new UserError(message: "Can't update uncontributable source.");
        }

        $values = $input->getArrayCopy();
        unset($values['sourceId']);

        $form = $this->formFactory->create(type: ApiSourceType::class, data: $source);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->resetVotes(source: $source);

        $this->em->flush();
        $this->indexer->finishBulk();

        return ['source' => $source];
    }

    private function resetVotes(Source $source): Source
    {
        foreach ($source->getVotes() as $vote) {
            $this->indexer->remove(entityFQN: ClassUtils::getClass(object: $vote), identifier: $vote->getId());
        }
        $source->resetVotes();

        return $source;
    }
}
