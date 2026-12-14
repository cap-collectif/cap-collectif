<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Service\ParticipationWorkflow\ParticipationCookieManager;
use Capco\AppBundle\Service\ProposalWorkflowAuthentication;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;

class ProposalWorkflowAuthenticationController extends AbstractController
{
    /**
     * @Route("/proposal-workflow/authenticate/{token}", name="app_proposal_workflow_authenticate", methods={"GET"}, options={"i18n" = false})
     */
    public function authenticate(string $token, ProposalWorkflowAuthentication $authentication): RedirectResponse
    {
        if ($this->getUser()) {
            throw $this->createAccessDeniedException();
        }
        ['participant' => $participant, 'redirectUrl' => $redirectUrl] = $authentication->consume(token: $token);
        $response = new RedirectResponse(url: $redirectUrl);
        $response->headers->setCookie(cookie: Cookie::create(name: ParticipationCookieManager::PARTICIPANT_COOKIE)
            ->withValue(value: base64_encode(string: $participant->getToken()))
            ->withSecure(secure: true)
            ->withHttpOnly(httpOnly: false)
            ->withSameSite(sameSite: Cookie::SAMESITE_LAX));
        $response->headers->set(key: 'Cache-Control', values: 'no-store, private');
        $response->headers->set(key: 'Referrer-Policy', values: 'no-referrer');

        return $response;
    }
}
