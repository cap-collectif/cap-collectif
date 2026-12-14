<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Notifier\UserNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class ResendEmailConfirmationMutation implements MutationInterface
{
    use ResolverTrait;

    final public const EMAIL_ALREADY_CONFIRMED = 'EMAIL_ALREADY_CONFIRMED';
    final public const EMAIL_RECENTLY_SENT = 'EMAIL_RECENTLY_SENT';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly UserNotifier $notifier,
        private readonly Publisher $publisher
    ) {}

    public function __invoke($user): array
    {
        $user = $this->preventNullableViewer(viewer: $user);

        if ($user->isEmailConfirmed() && !$user->getNewEmailToConfirm()) {
            $this->logger->warning(message: 'Already confirmed.');

            return ['errorCode' => self::EMAIL_ALREADY_CONFIRMED];
        }

        // security against mass click email resend
        if ($user->getEmailConfirmationSentAt() > (new \DateTime())->modify(modifier: '- 1 minutes')) {
            $this->logger->warning(message: 'Email already sent less than a minute ago.');

            return ['errorCode' => self::EMAIL_RECENTLY_SENT];
        }

        if ($user->getNewEmailToConfirm()) {
            $this->publisher->publish(
                messageType: 'user.email',
                message: new Message(
                    body: json_encode(value: [
                        'userId' => $user->getId(),
                    ])
                )
            );
        } else {
            $this->notifier->sendConfirmationEmailMessage(user: $user);
        }

        $user->setEmailConfirmationSentAt(new \DateTime());
        $this->em->flush();

        return ['errorCode' => null];
    }
}
