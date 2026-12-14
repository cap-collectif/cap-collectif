<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Step\StepUrlResolver;
use Capco\AppBundle\Service\ContributionValidator;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ParticipationWorkflow\ParticipationCookieManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class RequirementsController extends Controller
{
    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly TranslatorInterface $translator,
        private readonly ContributionValidator $contributionValidator,
        private readonly StepUrlResolver $stepUrlResolver,
        private readonly ParticipantHelper $participantHelper
    ) {}

    /**
     * @Route("/requirements/step/{stepId}/contribution/{contributionId}", name="requirements", options={"i18n" = false})
     */
    public function indexAction(Request $request, string $stepId, string $contributionId): Response
    {
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $this->getUser());

        if (!$step instanceof AbstractStep) {
            return $this->redirectToRoute(route: 'app_homepage');
        }

        if ($step->isClosed()) {
            $this->addFlash(
                type: 'danger',
                message: $this->translator->trans(id: 'step.closed.error', parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->redirectToRoute(route: 'app_homepage');
        }

        $participantToken = $request->cookies->get(key: ParticipationCookieManager::PARTICIPANT_COOKIE);

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $participantToken);
        } catch (ParticipantNotFoundException) {
            $participant = null;
        }

        $user = $this->getUser();

        if (!$user && !$participantToken) {
            return $this->render(view: '@CapcoApp/Requirements/index.html.twig', parameters: ['stepId' => $stepId, 'contributionId' => $contributionId]);
        }

        $contributor = $user ?? $participant;

        $contribution = $this->globalIdResolver->resolve(uuidOrGlobalId: $contributionId, userOrAnon: $contributor);
        if (!$this->contributionValidator->canContributeAgain(step: $step, contributor: $contributor, contribution: $contribution)) {
            $url = $this->stepUrlResolver->__invoke(step: $step) . '?toast={"variant":"danger","message":"participant-already-contributed-title"} ';

            return $this->redirect(url: $url);
        }

        return $this->render(view: '@CapcoApp/Requirements/index.html.twig', parameters: ['stepId' => $stepId, 'contributionId' => $contributionId]);
    }
}
