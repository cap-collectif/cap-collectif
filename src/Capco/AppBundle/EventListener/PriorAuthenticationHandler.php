<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Repository\UserConnectionRepository;
use Capco\AppBundle\Security\CaptchaChecker;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Utils\RequestGuesser;
use Capco\AppBundle\Utils\RequestParameter;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class PriorAuthenticationHandler
{
    final public const MAX_FAILED_LOGIN_ATTEMPT = 5;

    public function __construct(
        private readonly UserConnectionRepository $userConnectionRepository,
        private readonly Manager $toggleManager,
        private readonly LoggerInterface $logger,
        private readonly CaptchaChecker $captchaChecker
    ) {}

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if ('login_check' === RequestParameter::get(request: $request, key: '_route')) {
            if ($this->toggleManager->isActive(name: 'restrict_connection')) {
                $data = json_decode(json: $request->getContent(), associative: true);

                $email = $data['username'] ?? null;
                if (!$email) {
                    $event->setResponse(
                        response: new JsonResponse(data: ['reason' => 'Username must be provided.'], status: 401)
                    );

                    return;
                }

                $ip = RequestGuesser::getClientIpFromRequest(request: $request);
                $failedAttempts = $this->userConnectionRepository->countFailedAttemptByEmailAndIPInLastHour(
                    email: $email,
                    ip: $ip
                );

                if ($failedAttempts >= self::MAX_FAILED_LOGIN_ATTEMPT) {
                    if (!isset($data['captcha'])) {
                        $this->logger->warning(
                            message: 'Someone is certainly trying to bruteforce an email',
                            context: ['email' => $email]
                        );

                        $event->setResponse(
                            response: new JsonResponse(
                                data: ['reason' => 'You must provide a captcha to login.'],
                                status: 401
                            )
                        );
                    } else {
                        $success = $this->captchaChecker->__invoke(captcha: $data['captcha'], ip: $ip);
                        if (!$success) {
                            $event->setResponse(
                                response: new JsonResponse(data: ['reason' => 'Invalid captcha.'], status: 401)
                            );
                        }
                    }
                }
            }
        }
    }
}
