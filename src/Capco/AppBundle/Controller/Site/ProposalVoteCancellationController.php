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
        $isPost = $request->isMethod(method: 'POST');
        $token = (string) ($isPost ? $request->request : $request->query)->get(key: 'token', default: '');
        $payload = $this->tokens->read(token: $token);
        if (!$payload) {
            throw $this->createNotFoundException();
        }

        if (!$isPost) {
            $response = $this->render(view: '@CapcoApp/Step/cancelProposalVote.html.twig', parameters: ['token' => $token, 'withAccount' => $payload->account]);
        } else {
            if (!$this->isCsrfTokenValid(id: 'cancel-proposal-vote', token: (string) $request->request->get(key: '_token', default: ''))) {
                throw $this->createAccessDeniedException();
            }

            $step = $this->steps->find(id: $payload->stepId);
            if (!($step instanceof CollectStep || $step instanceof SelectionStep) || !$step->getProject()) {
                throw $this->createNotFoundException();
            }

            $proposal = $this->proposals->find(id: $payload->proposalId);
            [$status, $voter] = $this->cancellation->cancel(payload: $payload, step: $step, proposal: $proposal);
            $redirectUrl = $this->urls->getStepUrl(step: $step);
            if (ProposalVoteCancellation::AUTHENTICATED !== $status) {
                $redirectUrl .= '?' . http_build_query(data: [
                    'toast' => json_encode(value: $this->toast(status: $status, action: $step->getActionButtonLabel(), objectType: $proposal?->getType()), flags: \JSON_THROW_ON_ERROR),
                ]);
            }
            $response = $this->redirect(url: $redirectUrl, status: Response::HTTP_SEE_OTHER);

            $viewer = $this->getUser();
            if (null === $viewer && $voter instanceof User) {
                $this->loginManager->loginUser(firewallName: $this->firewallName, user: $voter);
            } elseif (null === $viewer && $voter instanceof Participant) {
                $response->headers->setCookie(cookie: Cookie::create(
                    name: ParticipationCookieManager::PARTICIPANT_COOKIE,
                    value: base64_encode(string: $voter->getToken()),
                    expire: new \DateTimeImmutable(datetime: '+1 year'),
                )->withSecure(secure: $request->isSecure())->withHttpOnly(httpOnly: false)->withSameSite(sameSite: Cookie::SAMESITE_LAX));
            }
        }

        $response->headers->set(key: 'Cache-Control', values: 'no-store, private');
        $response->headers->set(key: 'Referrer-Policy', values: 'no-referrer');
        $response->headers->set(key: 'X-Frame-Options', values: 'DENY');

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
                'voteType' => strtolower(string: $action),
                'objectType' => $objectType ?? 'proposal',
            ],
        ];
    }
}
