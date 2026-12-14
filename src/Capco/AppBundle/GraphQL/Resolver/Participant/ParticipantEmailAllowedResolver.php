<?php

namespace Capco\AppBundle\GraphQL\Resolver\Participant;

use Capco\AppBundle\Validator\Constraints\NotThrowableEmail;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ParticipantEmailAllowedResolver implements QueryInterface
{
    public function __construct(
        private readonly ValidatorInterface $validator
    ) {}

    public function __invoke(string $email): bool
    {
        return 0 === \count(value: $this->validator->validate(value: $email, constraints: [new NotBlank(), new NotThrowableEmail()]));
    }
}
