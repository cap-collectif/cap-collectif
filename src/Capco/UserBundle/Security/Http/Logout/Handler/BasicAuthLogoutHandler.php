<?php

namespace Capco\UserBundle\Security\Http\Logout\Handler;

use Capco\AppBundle\Enum\DeleteAccountType;
use Capco\AppBundle\Utils\RequestParameter;
use Symfony\Component\Routing\RouterInterface;

class BasicAuthLogoutHandler implements LogoutHandlerInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function handle(
        RedirectResponseWithRequestInterface $responseWithRequest
    ): RedirectResponseWithRequestInterface {
        $deleteType = RequestParameter::get(request: $responseWithRequest->getRequest(), key: 'deleteType');
        if ($deleteType) {
            $returnTo
                = DeleteAccountType::SOFT === $deleteType || DeleteAccountType::HARD === $deleteType
                    ? $this->router->generate(name: 'app_homepage', parameters: ['deleteType' => $deleteType])
                    : $responseWithRequest->getRequest()->headers->get(key: 'referer', default: '/');

            $responseWithRequest->getResponse()->setTargetUrl(url: $returnTo);
            $responseWithRequest
                ->getRequest()
                ->getSession()
                ->invalidate()
            ;
        }

        return $responseWithRequest;
    }
}
