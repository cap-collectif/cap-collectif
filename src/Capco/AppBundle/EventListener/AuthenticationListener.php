<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Entity\UserConnection;
use Capco\AppBundle\Service\OpenIDBackchannel;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\AuthenticationEvents;
use Symfony\Component\Security\Core\Event\AuthenticationFailureEvent;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;

class AuthenticationListener implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RequestGuesserInterface $requestGuesser,
        private readonly OpenIDBackchannel $openIDBackchannel,
        private readonly LoggerInterface $logger
    ) {}

    public function onAuthenticationFailure(AuthenticationFailureEvent $event): void
    {
        // Save an unsuccessfull user login.
        $data = $this->requestGuesser->getJsonContent();
        $email = $data['username'] ?? null;
        $userConnection = new UserConnection();
        $userConnection
            ->setSuccess(success: false)
            ->setEmail(email: $email)
            ->setIpAddress(ipAddress: $this->requestGuesser->getClientIp())
            ->setNavigator(navigator: $this->requestGuesser->getUserAgent())
        ;
        $this->em->persist($userConnection);
        $this->em->flush();
    }

    public function onAuthenticationSuccess(InteractiveLoginEvent $event): void
    {
        // Authentication
        $authenticationToken = $event->getAuthenticationToken();
        $user = $authenticationToken->getUser();
        if (!$user instanceof User) {
            return;
        }

        $request = $event->getRequest();
        $session = $request->getSession();
        $serialized = $authenticationToken->serialize();
        $session->set(name: 'theToken', value: $serialized);

        // Save a successfull user login.
        $data = $this->requestGuesser->getJsonContent();
        $email = $data['username'] ?? '';
        $userConnection = new UserConnection();
        $userConnection
            ->setUser(user: $user)
            ->setEmail(email: $email)
            ->setSuccess(success: true)
            ->setIpAddress(ipAddress: $this->requestGuesser->getClientIp())
            ->setNavigator(navigator: $this->requestGuesser->getUserAgent())
        ;

        if ($request->query->get(key: 'session_state')) {
            $this->setUserOpenIdSID(request: $request, user: $user);
        }
        $user->setLastLogin(lastLogin: new \DateTime());
        $this->em->persist($userConnection);

        $this->em->flush();
    }

    public static function getSubscribedEvents(): array
    {
        return [
            AuthenticationEvents::AUTHENTICATION_FAILURE => 'onAuthenticationFailure',
            AuthenticationEvents::AUTHENTICATION_SUCCESS => 'onAuthenticationSuccess',
        ];
    }

    private function setUserOpenIdSID(Request $request, User $user): void
    {
        $sessionId = $request->getSession()->getId();
        $openIdSid = $request->query->get(key: 'session_state');
        if (empty($openIdSid)) {
            $this->logger->error(message: __METHOD__ . ' : openId SID is required  - ' . var_export(value: $openIdSid, return: true));

            throw new \RuntimeException(message: 'openId SID is required');
        }

        if ($user->hasOpenIdSession(openIdSID: $openIdSid)) {
            $this->openIDBackchannel->processToDeleteUserRedisSession(user: $user, openIdSID: $openIdSid, flush: false);
        }
        $user->addOpenIdSessionId(openIdSessionId: $openIdSid, sessionId: $sessionId);
    }
}
