<?php

namespace Capco\AppBundle\EventListener;

use Capco\UserBundle\Security\Exception\ProjectAccessDeniedException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Twig\Environment;

class ProjectAccessDeniedExceptionListener
{
    public function __construct(
        protected LoggerInterface $logger,
        protected Environment $templating
    ) {}

    public function onKernelException(ExceptionEvent $event)
    {
        $exception = $event->getThrowable();

        if (!$exception instanceof ProjectAccessDeniedException) {
            return;
        }

        $params = ['title' => 'unauthorized-access'];

        $response = new Response(
            content: $this->templating->render(name: '@CapcoApp/Default/403.html.twig', context: $params),
            status: Response::HTTP_FORBIDDEN
        );
        $event->setResponse(response: $response);
    }
}
