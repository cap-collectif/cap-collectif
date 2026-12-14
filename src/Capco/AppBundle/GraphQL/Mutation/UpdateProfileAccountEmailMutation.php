<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Enum\UpdateUserEmailErrorCode;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\EmailDomainRepository;
use Capco\AppBundle\Security\RateLimiter;
use Capco\AppBundle\Service\User\AccountConfirmationSender;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\ApiProfileAccountFormType;
use Capco\UserBundle\Form\Type\CreatePasswordFormType;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Encoder\EncoderFactoryInterface;

class UpdateProfileAccountEmailMutation extends BaseUpdateProfile
{
    use MutationTrait;

    final public const RATE_LIMITER_ACTION = 'UpdateProfileAccountEmail';

    public function __construct(
        EntityManagerInterface $em,
        FormFactoryInterface $formFactory,
        LoggerInterface $logger,
        UserRepository $userRepository,
        private readonly Publisher $publisher,
        private readonly EncoderFactoryInterface $encoderFactory,
        private readonly EmailDomainRepository $emailDomainRepository,
        private readonly Manager $toggleManager,
        private readonly TokenGenerator $tokenGenerator,
        private readonly RateLimiter $rateLimiter,
        private readonly AccountConfirmationSender $accountConfirmationSender
    ) {
        parent::__construct(em: $em, formFactory: $formFactory, logger: $logger, userRepository: $userRepository);
    }

    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();

        $newEmailToConfirm = $arguments['email'];
        $password = $arguments['passwordConfirm'];
        $encoder = $this->encoderFactory->getEncoder(user: $viewer);
        $hasPassword = $viewer->hasPassword();
        $shouldPersistNewPassword = false;
        $isPasswordValid = false;

        if (true === $hasPassword) {
            $isPasswordValid = $encoder->isPasswordValid(encoded: $viewer->getPassword(), raw: $password, salt: $viewer->getSalt());

            // Some accounts are hashed with algorithms that can be validated natively.
            if (
                !$isPasswordValid
                && \is_string(value: $viewer->getPassword())
                && '' !== $viewer->getPassword()
                && \is_string(value: $password)
                && '' !== $password
            ) {
                $isPasswordValid = password_verify(password: $password, hash: $viewer->getPassword());
            }
        }

        $validateNewPassword = function () use ($password): ?array {
            $createPasswordForm = $this->formFactory->create(type: CreatePasswordFormType::class, data: null, options: [
                'csrf_protection' => false,
            ]);
            $createPasswordForm->submit(
                submittedData: [
                    'plainPassword' => $password,
                ],
                clearMissing: false
            );

            if (!$createPasswordForm->isValid()) {
                return ['error' => UpdateUserEmailErrorCode::PASSWORD_NOT_VALID];
            }

            return null;
        };

        if (
            true === $hasPassword
            && !$isPasswordValid
        ) {
            return ['error' => UpdateUserEmailErrorCode::SPECIFY_PASSWORD];
        }
        if (false === $hasPassword) {
            if ($this->isFranceConnectAccount(viewer: $viewer)) {
                $error = $validateNewPassword();
                if ($error) {
                    return $error;
                }
                $shouldPersistNewPassword = true;
            }
        }

        $this->rateLimiter->setLimit(limit: 3);

        if (
            false === $this->rateLimiter->canDoAction(action: self::RATE_LIMITER_ACTION, identifier: $viewer->getId())
        ) {
            return ['error' => RateLimiter::LIMIT_REACHED];
        }

        if ($this->userRepository->findOneByCanonicalEmail(email: $newEmailToConfirm)) {
            return ['error' => UpdateUserEmailErrorCode::ALREADY_USED_EMAIL];
        }

        if (
            $this->toggleManager->isActive(name: 'restrict_registration_via_email_domain')
            && !$this->emailDomainRepository->findOneBy(criteria: [
                'value' => explode(separator: '@', string: (string) $newEmailToConfirm)[1],
            ])
        ) {
            return ['error' => UpdateUserEmailErrorCode::UNAUTHORIZED_EMAIL_DOMAIN];
        }

        $form = $this->formFactory->create(type: ApiProfileAccountFormType::class, data: $viewer, options: [
            'csrf_protection' => false,
        ]);
        $form->submit(submittedData: ['newEmailToConfirm' => $newEmailToConfirm], clearMissing: false);
        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }

        // We generate a confirmation token to validate the new email
        $token = $this->tokenGenerator->generateToken();
        $viewer->setNewEmailConfirmationToken(token: $token);

        if ($shouldPersistNewPassword) {
            $viewer->setPlainPassword(plainPassword: $password);
        }

        $this->em->flush();

        if ($shouldPersistNewPassword) {
            $this->publisher->publish(
                messageType: 'user.password',
                message: new Message(
                    body: $this->encodeMessagePayload(payload: [
                        'userId' => $viewer->getId(),
                    ])
                )
            );
            $this->accountConfirmationSender->sendIfNeeded(user: $viewer);
        }

        $this->publisher->publish(
            messageType: 'user.email',
            message: new Message(
                body: $this->encodeMessagePayload(payload: [
                    'userId' => $viewer->getId(),
                ])
            )
        );

        return ['viewer' => $viewer];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function encodeMessagePayload(array $payload): string
    {
        try {
            return json_encode(value: $payload, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \RuntimeException(message: 'Unable to encode message payload.', code: 0, previous: $exception);
        }
    }

    private function isFranceConnectAccount(User $viewer): bool
    {
        try {
            return $viewer->isFranceConnectAccount();
        } catch (\Throwable) {
            return false;
        }
    }
}
