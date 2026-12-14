<?php

declare(strict_types=1);

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\Service\ParticipationWorkflow\ParticipationCookieManager;
use Capco\AppBundle\Service\ProposalVoteCancellation;
use Capco\AppBundle\Service\ProposalVoteCancellationToken;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\UserLoginService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProposalVoteCancellationController extends AbstractController
{
    public function __construct(
        private readonly ProposalVoteCancellationToken $tokens,
        private readonly ProposalVoteCancellation $cancellation,
        private readonly AbstractStepRepository $steps,
        private readonly ProposalRepository $proposals,
        private readonly UrlResolver $urls,
        private readonly UserLoginService $loginManager,
        private readonly string $firewallName,
    ) {}

    /**
     * @Route("/proposal-vote/cancel", name="app_proposal_vote_cancel", methods={"GET", "POST"}, options={"i18n" = false})
     */
    public function cancel(Request $request): Response
    {
        $isPost = $request->isMethod('POST');
        $token = (string) ($isPost ? $request->request : $request->query)->get('token', '');
        $payload = $this->tokens->read($token);
        if (!$payload) {
            throw $this->createNotFoundException();
        }

        if (!$isPost) {
            $response = $this->render('@CapcoApp/Step/cancelProposalVote.html.twig', ['token' => $token, 'withAccount' => $payload->account]);
        } else {
            if (!$this->isCsrfTokenValid('cancel-proposal-vote', (string) $request->request->get('_token', ''))) {
                throw $this->createAccessDeniedException();
            }

            $step = $this->steps->find($payload->stepId);
            if (!($step instanceof CollectStep || $step instanceof SelectionStep) || !$step->getProject()) {
                throw $this->createNotFoundException();
            }

            $proposal = $this->proposals->find($payload->proposalId);
            [$status, $voter] = $this->cancellation->cancel($payload, $step, $proposal);
            $redirectUrl = $this->urls->getStepUrl($step);
            if (ProposalVoteCancellation::AUTHENTICATED !== $status) {
                $redirectUrl .= '?' . http_build_query([
                    'toast' => json_encode($this->toast($status, $step->getActionButtonLabel(), $proposal?->getType()), \JSON_THROW_ON_ERROR),
                ]);
            }
            $response = $this->redirect($redirectUrl, Response::HTTP_SEE_OTHER);

            $viewer = $this->getUser();
            if (null === $viewer && $voter instanceof User) {
                $this->loginManager->loginUser($this->firewallName, $voter);
            } elseif (null === $viewer && $voter instanceof Participant) {
                $response->headers->setCookie(Cookie::create(
                    ParticipationCookieManager::PARTICIPANT_COOKIE,
                    base64_encode($voter->getToken()),
                    new \DateTimeImmutable('+1 year'),
                )->withSecure($request->isSecure())->withHttpOnly(false)->withSameSite(Cookie::SAMESITE_LAX));
            }
        }

        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Frame-Options', 'DENY');

        return $response;
    }

    /** @return array{variant: string, message: string, values?: array<string, string>} */
    private function toast(string $status, string $action, ?string $objectType): array
    {
        return [
            'variant' => match ($status) {
                ProposalVoteCancellation::CANCELLED => 'success',
                ProposalVoteCancellation::ALREADY_CANCELLED => 'info',
                ProposalVoteCancellation::INVALID => 'danger',
                default => 'warning',
            },
            'message' => 'front.proposal-vote.cancellation-' . $status,
            'values' => [
                'voteType' => strtolower($action),
                'objectType' => $objectType ?? 'proposal',
            ],
        ];
    }
}
