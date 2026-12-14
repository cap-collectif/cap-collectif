<?php

namespace Capco\AppBundle\GraphQL\Resolver\Response;

use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class ResponseResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke(AbstractResponse $response)
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();

        if ($response instanceof MediaResponse) {
            if (\in_array(needle: $currentSchemaName, haystack: ['public', 'preview'], strict: true)) {
                return $this->typeResolver->resolve(alias: 'PreviewMediaResponse');
            }

            return $this->typeResolver->resolve(alias: 'InternalMediaResponse');
        }

        if ($response instanceof ValueResponse) {
            if (\in_array(needle: $currentSchemaName, haystack: ['public', 'preview'], strict: true)) {
                return $this->typeResolver->resolve(alias: 'PreviewValueResponse');
            }

            return $this->typeResolver->resolve(alias: 'InternalValueResponse');
        }

        throw new UserError(message: 'Could not resolve type of Response.');
    }
}
