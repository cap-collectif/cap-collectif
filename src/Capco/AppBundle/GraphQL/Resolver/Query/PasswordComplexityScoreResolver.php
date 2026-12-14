<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use ZxcvbnPhp\Zxcvbn;

class PasswordComplexityScoreResolver implements QueryInterface
{
    public function __construct(
        private readonly Zxcvbn $zxcvbn
    ) {}

    public function __invoke(Argument $args): int
    {
        $password = $args->offsetGet(offset: 'password');
        $userData = [];
        if ($args->offsetGet(offset: 'email')) {
            $userData[] = $args->offsetGet(offset: 'email');
        }
        if ($args->offsetGet(offset: 'username')) {
            $userData[] = $args->offsetGet(offset: 'username');
        }
        $strength = $this->zxcvbn->passwordStrength(password: $password, userInputs: $userData);

        return $strength['score'] ?? 0;
    }
}
