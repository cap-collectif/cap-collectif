<?php

namespace Capco\AppBundle\GraphQL\Mutation\Mailing;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Mailer\SenderEmailDomains\SenderEmailDomainsManager;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class CreateSenderEmailDomainMutation implements MutationInterface
{
    use MutationTrait;

    final public const ALREADY_EXIST = 'ALREADY_EXIST';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SenderEmailDomainsManager $manager
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        try {
            $domain = $this->manager->createSenderEmailDomain(
                domain: $input->offsetGet(offset: 'value'),
                service: $input->offsetGet(offset: 'service')
            );

            $this->em->persist($domain);
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            return ['errorCode' => self::ALREADY_EXIST];
        }

        return ['senderEmailDomain' => $domain];
    }
}
