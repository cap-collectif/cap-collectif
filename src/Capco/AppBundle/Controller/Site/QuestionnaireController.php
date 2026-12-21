<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Utils\RequestParameter;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class QuestionnaireController extends AbstractController
{
    /**
     * @Route("/confirmAnonymousEmail", name="capco_app_questionnaire_confirm_anonymous_email", options={"i18n" = false})
     */
    public function confirmAnonymousEmail(
        ParticipantRepository $repository,
        EntityManagerInterface $entityManager,
        LoggerInterface $logger,
        TranslatorInterface $translator,
        Request $request
    ): RedirectResponse {
        $token = RequestParameter::get(request: $request, key: 'token') ?? '';
        $participant = $repository->findOneBy(criteria: ['confirmationToken' => $token]);
        if (null === $participant) {
            $logger->info(message: "invalid token {$token} used to confirm anonymous email");
            $this->addFlash(type: 'danger', message: $translator->trans(id: 'invalid-token', parameters: [], domain: 'CapcoAppBundle'));

            return $this->redirectToRoute(route: 'app_homepage');
        }

        if ($participant->isEmailConfirmed()) {
            $this->addFlash(
                type: 'danger',
                message: $translator->trans(id: 'email.published.already', parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->redirectToRoute(route: 'app_homepage');
        }

        $participant->setConfirmationToken(confirmationToken: null);
        $entityManager->flush();
        $this->addFlash(
            type: 'success',
            message: $translator->trans(id: 'thanks-email-confirmation', parameters: [], domain: 'CapcoAppBundle')
        );

        return $this->redirectToRoute(route: 'app_homepage');
    }
}
