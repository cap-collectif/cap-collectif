<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Form\OpinionVersionType;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class AddVersionMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private FormFactoryInterface $formFactory,
        private OpinionRepository $opinionRepo,
        private RedisStorageHelper $redisStorage,
        private LoggerInterface $logger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $opinionId = $input->offsetGet(offset: 'opinionId');
        $opinion = $this->opinionRepo->find(id: GlobalId::fromGlobalId(globalId: $opinionId)['id']);

        if (!$opinion || !$opinion instanceof Opinion) {
            $this->logger->error(message: "Unknown opinion with id: {$opinionId}");
            $error = ['message' => 'Unknown opinion.'];

            return ['version' => null, 'versionEdge' => null, 'userErrors' => [$error]];
        }

        if (!$opinion->canContribute(user: $viewer)) {
            $this->logger->error(
                message: 'Can\'t add a version to an uncontributable opinion with id: ' . $opinionId
            );
            $error = ['message' => 'Can\'t add a version to an uncontributable opinion.'];

            return ['version' => null, 'versionEdge' => null, 'userErrors' => [$error]];
        }

        if (0 === $opinion->getOpinionType()->isVersionable()) {
            $this->logger->error(message: "Can't add a version to an unversionable opinion.");
            $error = ['message' => "Can't add a version to an unversionable opinion."];

            return ['version' => null, 'versionEdge' => null, 'userErrors' => [$error]];
        }

        $version = (new OpinionVersion())->setAuthor(author: $viewer)->setParent(parent: $opinion);
        $values = $input->getArrayCopy();
        unset($values['opinionId']);

        $form = $this->formFactory->create(type: OpinionVersionType::class, data: $version);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->em->persist($version);
        $this->em->flush();

        $this->redisStorage->recomputeUserCounters(user: $viewer);

        $totalCount = 0;
        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: $totalCount), node: $version);

        return ['version' => $version, 'versionEdge' => $edge, 'userErrors' => []];
    }
}
