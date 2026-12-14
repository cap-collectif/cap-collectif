<?php

namespace Capco\AppBundle\GraphQL\Mutation\NewsletterSubscription;

use Capco\AppBundle\Entity\NewsletterSubscription;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class CreateNewsletterSubscriptionMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly NewsletterSubscriptionEmailValidator $emailValidator
    ) {}

    /**
     * @return array{newsletterSubscription: null|NewsletterSubscription, errorCode: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $email = trim(string: (string) $input->offsetGet(offset: 'email'));
        if ($errorCode = $this->emailValidator->getErrorCode(email: $email)) {
            return ['newsletterSubscription' => null, 'errorCode' => $errorCode];
        }

        $newsletterSubscription = (new NewsletterSubscription())
            ->setEmail(email: $email)
            ->setIsEnabled(isEnabled: (bool) $input->offsetGet(offset: 'isEnabled'))
        ;

        $this->entityManager->persist($newsletterSubscription);
        $this->entityManager->flush();

        return ['newsletterSubscription' => $newsletterSubscription, 'errorCode' => null];
    }
}
