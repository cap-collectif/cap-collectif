<?php

namespace Capco\AppBundle\GraphQL\Resolver\Traits;

use Overblog\GraphQLBundle\Definition\Argument;

trait MutationTrait
{
    private function formatInput(Argument $input): void
    {
        $inputFormatted = $input->offsetGet(offset: 'input');
        $input->exchangeArray(array: $inputFormatted);
    }
}
