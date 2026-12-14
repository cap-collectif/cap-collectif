<?php

namespace Capco\AppBundle\GraphQL\Resolver\District;

use Capco\AppBundle\Entity\District\AbstractDistrict;
use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class DistrictTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke(AbstractDistrict $district): Type
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();

        if ($district instanceof ProposalDistrict) {
            if (\in_array(needle: $currentSchemaName, haystack: ['internal', 'dev'])) {
                return $this->typeResolver->resolve(alias: 'InternalProposalDistrict');
            }
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewProposalDistrict');
            }
        }
        if ($district instanceof GlobalDistrict) {
            if (\in_array(needle: $currentSchemaName, haystack: ['internal', 'dev'])) {
                return $this->typeResolver->resolve(alias: 'InternalGlobalDistrict');
            }
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewGlobalDistrict');
            }
        }

        throw new UserError(message: 'Could not resolve type of District.');
    }
}
