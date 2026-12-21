<?php

namespace Capco\AppBundle\GraphQL\Mutation\Newsletter;

use Capco\AppBundle\Entity\NewsletterSubscription;
use Capco\AppBundle\Form\NewsletterSubscriptionType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Mailer\SendInBlue\SendInBluePublisher;
use Capco\AppBundle\Repository\NewsletterSubscriptionRepository;
use Capco\AppBundle\Security\CaptchaChecker;
use Capco\AppBundle\Security\RateLimiter;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class SubscribeNewsletterMutation implements MutationInterface
{
    use MutationTrait;

    final public const FEATURE_NOT_ENABLED = 'FEATURE_NOT_ENABLED';
    final public const INVALID_CAPTCHA = 'INVALID_CAPTCHA';
    final public const EMAIL_ALREADY_SUBSCRIBED = 'EMAIL_ALREADY_SUBSCRIBED';
    final public const RATE_LIMITER_ACTION = 'RegisterMutation';
    final public const RATE_LIMIT_REACHED = 'RATE_LIMIT_REACHED';

    public function __construct(
        private readonly Manager $toggleManager,
        private readonly LoggerInterface $logger,
        private readonly CaptchaChecker $captchaChecker,
        private readonly RequestGuesserInterface $requestGuesser,
        private readonly FormFactoryInterface $formFactory,
        private EntityManagerInterface $entityManager,
        private readonly NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        private readonly UserRepository $userRepository,
        private readonly RateLimiter $rateLimiter,
        private readonly SendInBluePublisher $sendInBluePublisher
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        if (!$this->toggleManager->isActive(name: Manager::newsletter)) {
            return ['errorCode' => self::FEATURE_NOT_ENABLED];
        }

        if (
            !$this->rateLimiter
                ->setLimit(limit: 3)
                ->canDoAction(action: self::RATE_LIMITER_ACTION, identifier: $this->requestGuesser->getClientIp())
        ) {
            return ['errorCode' => self::RATE_LIMIT_REACHED];
        }

        $data = $args->getArrayCopy();

        $ip = $this->requestGuesser->getClientIp();
        $email = $data['email'];

        if (
            $this->toggleManager->hasOneActive(names: [Manager::captcha, Manager::turnstile_captcha])
            && (!isset($data['captcha']) || !$this->captchaChecker->__invoke(captcha: $data['captcha'], ip: $ip))
        ) {
            $this->logger->warning(message: 'Someone is certainly trying to bruteforce an email', context: [
                'email' => $email,
            ]);

            return ['errorCode' => self::INVALID_CAPTCHA];
        }

        unset($data['captcha']);

        $subscription = new NewsletterSubscription();
        $subscription->setEmail(email: $email);

        $form = $this->formFactory->create(type: NewsletterSubscriptionType::class, data: $subscription);

        /** @var NewsletterSubscription $existingNewsletterSubscription */
        $existingNewsletterSubscription = $this->newsletterSubscriptionRepository->findOneBy(criteria: [
            'email' => $subscription->getEmail(),
        ]);

        if ($existingNewsletterSubscription && $existingNewsletterSubscription->getIsEnabled()) {
            return ['errorCode' => self::EMAIL_ALREADY_SUBSCRIBED];
        }

        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }

        /** @var User $userToNotify */
        $userToNotify = $this->userRepository->findOneBy(criteria: [
            'email' => $subscription->getEmail(),
        ]);
        $em = $this->entityManager;

        if ($userToNotify) {
            $userNotification = $userToNotify->getNotificationsConfiguration();
            if (!$userNotification->isConsentExternalCommunication()) {
                $userToNotify->setNotificationsConfiguration(
                    notificationsConfiguration: $userNotification->setConsentExternalCommunication(consentExternalCommunication: true)
                );
                $this->sendInBluePublisher->pushToSendinblue(method: 'addUserToSendInBlue', args: [
                    'user' => $userToNotify,
                ]);
            }
        } elseif (!$existingNewsletterSubscription) {
            $em->persist($subscription);
            $this->sendInBluePublisher->pushToSendinblue(method: 'addEmailToSendInBlue', args: [
                'email' => $subscription->getEmail(),
            ]);
        } elseif (!$existingNewsletterSubscription->getIsEnabled()) {
            $existingNewsletterSubscription->setIsEnabled(isEnabled: true);
            $this->sendInBluePublisher->pushToSendinblue(method: 'addEmailToSendInBlue', args: [
                'email' => $existingNewsletterSubscription->getEmail(),
            ]);
        }

        $em->flush();

        return ['email' => $email];
    }
}
