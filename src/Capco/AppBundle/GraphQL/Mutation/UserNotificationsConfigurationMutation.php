<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Form\UserNotificationsConfigurationType;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Mailer\SendInBlue\SendInBluePublisher;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class UserNotificationsConfigurationMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
        private readonly FormFactoryInterface $formFactory,
        private readonly SendInBluePublisher $sendInBluePublisher
    ) {}

    /**
     * @return array<string, User>
     */
    public function __invoke(Argument $args, User $user): array
    {
        $this->formatInput(input: $args);
        $userNotificationsConfiguration = $user->getNotificationsConfiguration();
        $wasConsentingInternalComm = $userNotificationsConfiguration->isConsentInternalCommunication();
        $form = $this->formFactory->create(
            type: UserNotificationsConfigurationType::class,
            data: $userNotificationsConfiguration
        );
        $values = $args->getArrayCopy();
        $form->submit(submittedData: $values);
        if (!$form->isValid()) {
            $this->logger->error(
                message: static::class
                    . ' changeUserNotification: '
                    . (string) $form->getErrors(deep: true, flatten: false)
            );

            throw new UserError(message: 'Could not update your notification settings.');
        }

        if (true === $values['consentInternalCommunication'] && !$wasConsentingInternalComm && $user->isEmailConfirmed()) {
            $this->sendInBluePublisher->pushToSendinblue(method: 'addEmailToSendInBlue', args: ['user' => $user->getEmail()]);
        } elseif (false === $values['consentInternalCommunication'] && $wasConsentingInternalComm && $user->isEmailConfirmed()) {
            $this->sendInBluePublisher->pushToSendinblue(method: 'blackListUser', args: ['email' => $user->getEmail()]);
        }

        $this->entityManager->flush();

        return ['user' => $userNotificationsConfiguration->getUser()];
    }
}
