<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation\Newsletter;

use Capco\AppBundle\Entity\NewsletterSubscription;
use Capco\AppBundle\Form\NewsletterSubscriptionType;
use Capco\AppBundle\GraphQL\Mutation\Newsletter\SubscribeNewsletterMutation;
use Capco\AppBundle\Mailer\SendInBlue\SendInBluePublisher;
use Capco\AppBundle\Repository\NewsletterSubscriptionRepository;
use Capco\AppBundle\Security\CaptchaChecker;
use Capco\AppBundle\Security\RateLimiter;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Utils\RequestGuesser;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Error\UserErrors;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class SubscribeNewsletterMutationSpec extends ObjectBehavior
{
    public function let(
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        SendInBluePublisher $sendInBluePublisher
    ) {
        $this->beConstructedWith(
            $toggleManager,
            $logger,
            $captchaChecker,
            new RequestGuesser(requestStack: new RequestStack()),
            $formFactory,
            $entityManager,
            $newsletterSubscriptionRepository,
            $userRepository,
            $rateLimiter,
            $sendInBluePublisher
        );
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(SubscribeNewsletterMutation::class);
    }

    public function it_should_have_newsletter_toggle_on(Manager $toggleManager)
    {
        $args = new Arg();
        $toggleManager->isActive(name: Manager::newsletter)->willReturn(false);
        $args->exchangeArray(array: ['input' => $args->getArrayCopy()]);

        $payload = $this->__invoke($args);
        $payload->shouldHaveCount(1);
        $payload['errorCode']->shouldBe(SubscribeNewsletterMutation::FEATURE_NOT_ENABLED);
    }

    public function it_should_have_a_captcha(
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        SendInBluePublisher $sendInBluePublisher
    ) {
        $args = new Arg();
        $request = Request::create(uri: '', method: 'POST', parameters: [], cookies: [], files: [], server: ['REMOTE_ADDR' => '']);

        $this->beConstructedWithRequest(
            request: $request,
            toggleManager: $toggleManager,
            logger: $logger,
            captchaChecker: $captchaChecker,
            formFactory: $formFactory,
            entityManager: $entityManager,
            newsletterSubscriptionRepository: $newsletterSubscriptionRepository,
            userRepository: $userRepository,
            rateLimiter: $rateLimiter,
            sendInBluePublisher: $sendInBluePublisher
        );

        $email = 'something@email.com';

        $toggleManager->isActive(name: Manager::newsletter)->willReturn(true);
        $toggleManager
            ->hasOneActive(names: [Manager::captcha, Manager::turnstile_captcha])
            ->willReturn(true)
        ;
        $captchaChecker
            ->__invoke(captcha: Argument::type(type: 'string'), ip: Argument::type(type: 'string'))
            ->shouldNotBeCalled()
        ;
        $args->exchangeArray(array: ['email' => $email]);
        $args->exchangeArray(array: ['input' => $args->getArrayCopy()]);

        $payload = $this->__invoke($args);
        $payload->shouldHaveCount(1);
        $payload['errorCode']->shouldBe(SubscribeNewsletterMutation::INVALID_CAPTCHA);
    }

    public function it_should_have_a_valid_captcha(
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        SendInBluePublisher $sendInBluePublisher
    ) {
        $args = new Arg();
        $request = Request::create(uri: '', method: 'POST', parameters: [], cookies: [], files: [], server: ['REMOTE_ADDR' => '']);

        $this->beConstructedWithRequest(
            request: $request,
            toggleManager: $toggleManager,
            logger: $logger,
            captchaChecker: $captchaChecker,
            formFactory: $formFactory,
            entityManager: $entityManager,
            newsletterSubscriptionRepository: $newsletterSubscriptionRepository,
            userRepository: $userRepository,
            rateLimiter: $rateLimiter,
            sendInBluePublisher: $sendInBluePublisher
        );

        $email = 'something@email.com';
        $captcha = 'whatever';

        $toggleManager->isActive(name: Manager::newsletter)->willReturn(true);
        $toggleManager
            ->hasOneActive(names: [Manager::captcha, Manager::turnstile_captcha])
            ->willReturn(true)
        ;
        $captchaChecker
            ->__invoke(captcha: $captcha, ip: '')
            ->shouldBeCalled()
            ->willReturn(false)
        ;
        $args->exchangeArray(array: ['email' => $email, 'captcha' => $captcha]);
        $args->exchangeArray(array: ['input' => $args->getArrayCopy()]);

        $payload = $this->__invoke($args);
        $payload->shouldHaveCount(1);
        $payload['errorCode']->shouldBe(SubscribeNewsletterMutation::INVALID_CAPTCHA);
    }

    public function it_should_not_validate_captcha_if_feature_is_disabled(
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        FormInterface $form,
        SendInBluePublisher $sendInBluePublisher
    ) {
        $args = new Arg();
        $email = $this->getEmailToSubscribe(
            toggleManager: $toggleManager,
            logger: $logger,
            captchaChecker: $captchaChecker,
            formFactory: $formFactory,
            entityManager: $entityManager,
            newsletterSubscriptionRepository: $newsletterSubscriptionRepository,
            userRepository: $userRepository,
            rateLimiter: $rateLimiter,
            args: $args,
            form: $form,
            sendInBluePublisher: $sendInBluePublisher
        );
        $args->exchangeArray(array: ['input' => $args->getArrayCopy()]);

        $this->__invoke($args);
    }

    public function it_should_have_a_valid_email(
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        Publisher $publisher,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        FormInterface $form,
        SendInBluePublisher $sendInBluePublisher
    ) {
        $args = new Arg();
        $request = Request::create(uri: '', method: 'POST', parameters: [], cookies: [], files: [], server: ['REMOTE_ADDR' => '']);

        $this->beConstructedWithRequest(
            request: $request,
            toggleManager: $toggleManager,
            logger: $logger,
            captchaChecker: $captchaChecker,
            formFactory: $formFactory,
            entityManager: $entityManager,
            newsletterSubscriptionRepository: $newsletterSubscriptionRepository,
            userRepository: $userRepository,
            rateLimiter: $rateLimiter,
            sendInBluePublisher: $sendInBluePublisher
        );

        $email = '';

        $toggleManager->isActive(name: Manager::newsletter)->willReturn(true);
        $toggleManager
            ->hasOneActive(names: [Manager::captcha, Manager::turnstile_captcha])
            ->willReturn(false)
        ;
        $args->exchangeArray(array: ['email' => $email]);

        $formFactory
            ->create(
                type: NewsletterSubscriptionType::class,
                data: Argument::type(type: NewsletterSubscription::class)
            )
            ->shouldBeCalledOnce()
            ->willReturn($form)
        ;
        $form->submit(submittedData: ['email' => $email], clearMissing: false)->shouldBeCalledOnce();
        $form->isValid()->willReturn(false);
        $form->getErrors(deep: Argument::any(), flatten: Argument::any())->willReturn([]);
        $form->all()->willReturn([]);
        $args->exchangeArray(array: ['input' => $args->getArrayCopy()]);

        $this->shouldThrow(UserErrors::class)->during(method: '__invoke', arguments: [$args]);
    }

    public function it_should_subscribe_new_email(
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        Publisher $publisher,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        FormInterface $form,
        SendInBluePublisher $sendInBluePublisher
    ) {
        $args = new Arg();
        $email = $this->getEmailToSubscribe(
            toggleManager: $toggleManager,
            logger: $logger,
            captchaChecker: $captchaChecker,
            formFactory: $formFactory,
            entityManager: $entityManager,
            newsletterSubscriptionRepository: $newsletterSubscriptionRepository,
            userRepository: $userRepository,
            rateLimiter: $rateLimiter,
            args: $args,
            form: $form,
            sendInBluePublisher: $sendInBluePublisher
        );

        $sendInBluePublisher
            ->pushToSendinblue(method: Argument::type(type: 'string'), args: Argument::type(type: 'array'))
            ->shouldBeCalledOnce()
        ;
        $args->exchangeArray(array: ['input' => $args->getArrayCopy()]);

        $payload = $this->__invoke($args);
        $payload->shouldHaveCount(1);
        $payload['email']->shouldBe($email);
    }

    public function it_should_subscribe_existing_subscription(
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        FormInterface $form,
        SendInBluePublisher $sendInBluePublisher
    ) {
        $args = new Arg();
        $email = $this->getEmailToSubscribe(
            toggleManager: $toggleManager,
            logger: $logger,
            captchaChecker: $captchaChecker,
            formFactory: $formFactory,
            entityManager: $entityManager,
            newsletterSubscriptionRepository: $newsletterSubscriptionRepository,
            userRepository: $userRepository,
            rateLimiter: $rateLimiter,
            args: $args,
            form: $form,
            sendInBluePublisher: $sendInBluePublisher
        );

        $newsletterSubscription = new NewsletterSubscription();
        $newsletterSubscription->setEmail(email: $email);
        $newsletterSubscription->setIsEnabled(isEnabled: false);
        $newsletterSubscriptionRepository
            ->findOneBy(criteria: Argument::type(type: 'array'))
            ->shouldBeCalledOnce()
            ->willReturn($newsletterSubscription)
        ;

        $sendInBluePublisher
            ->pushToSendinblue(method: Argument::type(type: 'string'), args: Argument::type(type: 'array'))
            ->shouldBeCalledOnce()
        ;
        $args->exchangeArray(array: ['input' => $args->getArrayCopy()]);

        $payload = $this->__invoke($args);
        $payload->shouldHaveCount(1);
        $payload['email']->shouldBe($email);
    }

    public function it_should_subscribe_existing_user(
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        FormInterface $form,
        SendInBluePublisher $sendInBluePublisher
    ) {
        $args = new Arg();
        $email = $this->getEmailToSubscribe(
            toggleManager: $toggleManager,
            logger: $logger,
            captchaChecker: $captchaChecker,
            formFactory: $formFactory,
            entityManager: $entityManager,
            newsletterSubscriptionRepository: $newsletterSubscriptionRepository,
            userRepository: $userRepository,
            rateLimiter: $rateLimiter,
            args: $args,
            form: $form,
            sendInBluePublisher: $sendInBluePublisher
        );

        $user = new User();
        $user->setEmail(email: $email);
        $user->setConsentExternalCommunication(consentExternalCommunication: false);
        $user->getNotificationsConfiguration()->setUser(user: $user);
        $userRepository
            ->findOneBy(criteria: Argument::type(type: 'array'))
            ->shouldBeCalledOnce()
            ->willReturn($user)
        ;

        $sendInBluePublisher
            ->pushToSendinblue(method: Argument::type(type: 'string'), args: Argument::type(type: 'array'))
            ->shouldBeCalledOnce()
        ;
        $args->exchangeArray(array: ['input' => $args->getArrayCopy()]);

        $payload = $this->__invoke($args);
        $payload->shouldHaveCount(1);
        $payload['email']->shouldBe($email);
    }

    public function it_should_check_rate_limiting(
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        SendInBluePublisher $sendInBluePublisher
    ) {
        $args = new Arg();
        $request = Request::create(uri: '', method: 'POST', parameters: [], cookies: [], files: [], server: ['REMOTE_ADDR' => '']);

        $this->beConstructedWithRequest(
            request: $request,
            toggleManager: $toggleManager,
            logger: $logger,
            captchaChecker: $captchaChecker,
            formFactory: $formFactory,
            entityManager: $entityManager,
            newsletterSubscriptionRepository: $newsletterSubscriptionRepository,
            userRepository: $userRepository,
            rateLimiter: $rateLimiter,
            sendInBluePublisher: $sendInBluePublisher
        );
        $toggleManager->isActive(name: Manager::newsletter)->willReturn(true);

        $rateLimiter
            ->canDoAction(action: Argument::type(type: 'string'), identifier: Argument::type(type: 'string'))
            ->willReturn(false)
        ;
        $args->exchangeArray(array: ['input' => $args->getArrayCopy()]);

        $payload = $this->__invoke($args);
        $payload->shouldHaveCount(1);
        $payload['errorCode']->shouldBe(SubscribeNewsletterMutation::RATE_LIMIT_REACHED);
    }

    protected function beConstructedWithRequest(
        Request $request,
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        SendInBluePublisher $sendInBluePublisher
    ): void {
        $requestStack = new RequestStack();
        $requestStack->push(request: $request);

        $rateLimiter->setLimit(limit: Argument::type(type: 'int'))->willReturn($rateLimiter);
        $rateLimiter
            ->canDoAction(action: Argument::type(type: 'string'), identifier: Argument::type(type: 'string'))
            ->willReturn(true)
        ;

        $this->beConstructedWith(
            $toggleManager,
            $logger,
            $captchaChecker,
            new RequestGuesser(requestStack: $requestStack),
            $formFactory,
            $entityManager,
            $newsletterSubscriptionRepository,
            $userRepository,
            $rateLimiter,
            $sendInBluePublisher
        );
    }

    private function getEmailToSubscribe(
        Manager $toggleManager,
        LoggerInterface $logger,
        CaptchaChecker $captchaChecker,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        UserRepository $userRepository,
        RateLimiter $rateLimiter,
        Arg $args,
        FormInterface $form,
        SendInBluePublisher $sendInBluePublisher
    ): string {
        $request = Request::create(uri: '', method: 'POST', parameters: [], cookies: [], files: [], server: ['REMOTE_ADDR' => '']);

        $this->beConstructedWithRequest(
            request: $request,
            toggleManager: $toggleManager,
            logger: $logger,
            captchaChecker: $captchaChecker,
            formFactory: $formFactory,
            entityManager: $entityManager,
            newsletterSubscriptionRepository: $newsletterSubscriptionRepository,
            userRepository: $userRepository,
            rateLimiter: $rateLimiter,
            sendInBluePublisher: $sendInBluePublisher
        );

        $email = 'something@email.com';

        $toggleManager->isActive(name: Manager::newsletter)->willReturn(true);
        $args->exchangeArray(array: array_replace($args->getArrayCopy(), ['email' => $email]));
        $toggleManager
            ->hasOneActive(names: [Manager::captcha, Manager::turnstile_captcha])
            ->willReturn(false)
        ;
        $captchaChecker
            ->__invoke(captcha: Argument::type(type: 'string'), ip: Argument::type(type: 'string'))
            ->shouldNotBeCalled()
        ;
        $formFactory
            ->create(
                type: NewsletterSubscriptionType::class,
                data: Argument::type(type: NewsletterSubscription::class)
            )
            ->shouldBeCalledOnce()
            ->willReturn($form)
        ;
        $form->submit(submittedData: ['email' => $email], clearMissing: false)->shouldBeCalledOnce();
        $form
            ->isValid()
            ->shouldBeCalledOnce()
            ->willReturn(true)
        ;

        return $email;
    }
}
