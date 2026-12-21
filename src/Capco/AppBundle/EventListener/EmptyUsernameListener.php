<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Utils\RequestParameter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Twig\Environment;

class EmptyUsernameListener
{
    public function __construct(
        protected TokenStorageInterface $tokenStorage,
        protected Environment $templating
    ) {}

    public function onKernelRequest(RequestEvent $event)
    {
        if (!$event->isMasterRequest()) {
            return;
        }
        $token = $this->tokenStorage->getToken();
        // Skip if anonymous
        if (!$token || 'anon.' === $token->getUser()) {
            return;
        }
        // Skip if user has a username
        if (!empty($token->getUser()->getUsername())) {
            return;
        }
        $request = $event->getRequest();
        $route = RequestParameter::get(request: $request, key: '_route');
        // Skip if route is allowed
        $routes = array_merge(ShieldListener::AVAILABLE_ROUTES, [
            'graphql_endpoint',
            'graphql_multiple_endpoint',
        ]);
        if (\in_array(needle: $route, haystack: $routes, strict: true)) {
            return;
        }
        if (str_contains(haystack: (string) $route, needle: '_imagine')) {
            return;
        }
        $response = new Response(
            content: $this->templating->render(name: '@CapcoApp/Default/choose_a_username.html.twig')
        );
        $event->setResponse(response: $response);
    }
}
