<?php

namespace Capco\AppBundle\Controller\Site\Organization;

use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\AppBundle\Repository\Organization\PendingOrganizationInvitationRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\UserLoginService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class OrganizationController extends AbstractController
{
    public function __construct(
        private readonly PendingOrganizationInvitationRepository $pendingOrganizationInvitationRepository,
        private readonly TranslatorInterface $translator,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly UserLoginService $loginManager,
        private readonly string $firewallName
    ) {}

    /**
     * @Route("/invitation/organization/{token}", name="capco_app_organization_invitation", options={"i18n" = false})
     */
    public function acceptInvitation(string $token): RedirectResponse
    {
        $invitation = $this->pendingOrganizationInvitationRepository->findOneBy(criteria: [
            'token' => $token,
        ]);
        $response = new RedirectResponse(url: '/admin-next/projects');
        $viewerIsConnected = $this->getUser() instanceof User;
        if (
            null === $invitation
            || ($viewerIsConnected && $invitation->getUser() !== $this->getUser())
        ) {
            $this->addFlash(
                type: 'danger',
                message: $this->translator->trans(id: 'invalid-token', parameters: [], domain: 'CapcoAppBundle')
            );
            $this->logger->debug(message: __METHOD__ . ' : invalid token ' . $token);
            $response->setTargetUrl(url: '/');

            return $response;
        }

        $this->validateInvitation(invitation: $invitation);
        if (!$viewerIsConnected && $invitation->getUser()) {
            $this->loginManager->loginUser(firewallName: $this->firewallName, user: $invitation->getUser());
        }
        $this->addFlash(
            type: 'success',
            message: $this->translator->trans(
                id: 'notify-success-joint-organization',
                parameters: ['organizationName' => $invitation->getOrganization()->getTitle()],
                domain: 'CapcoAppBundle'
            )
        );

        return $response;
    }

    private function validateInvitation(PendingOrganizationInvitation $invitation): void
    {
        $memberShip = new OrganizationMember();
        $memberShip->setOrganization(organization: $invitation->getOrganization());
        $memberShip->setUser(user: $invitation->getUser());
        $memberShip->setRole(role: $invitation->getRole());

        $this->em->remove($invitation);

        $this->em->persist($memberShip);
        $this->em->flush();
        $this->logger->debug(
            message: __METHOD__
                . ' : '
                . $invitation->getUser()->getUsername()
                . ' joins '
                . $invitation->getOrganization()->getUsername()
        );
    }
}
