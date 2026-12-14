<?php

namespace Capco\AppBundle\GraphQL\Mutation\District;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;

class DeleteGlobalDistrictMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        protected LoggerInterface $logger,
        protected EntityManagerInterface $em,
        protected GlobalIdResolver $globalIdResolver
    ) {}

    public function __invoke(Argument $input, $viewer): array
    {
        $this->formatInput(input: $input);
        $globalDistrictId = $input->offsetGet(offset: 'id');

        $globalDistrict = $this->globalIdResolver->resolve(uuidOrGlobalId: $globalDistrictId, userOrAnon: $viewer);

        if (!$globalDistrict instanceof GlobalDistrict) {
            $error = [
                'message' => sprintf('Unknown project district with id: %s', $globalDistrictId),
            ];
            $this->logger->error(
                message: sprintf('Unknown project district with id: %s', $globalDistrictId)
            );

            return ['deletedDistrictId' => null, 'userErrors' => [$error]];
        }

        $this->em->remove($globalDistrict);
        $this->em->flush();

        return ['deletedDistrictId' => $globalDistrictId, 'userErrors' => []];
    }
}
