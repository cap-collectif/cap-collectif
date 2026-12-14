<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalRevision;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalRevisionMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalRevisionRevisedMessage;
use Capco\AppBundle\Repository\ProposalRevisionRepository;
use Capco\AppBundle\Repository\SiteColorRepository;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;

class ProposalRevisionNotifier extends BaseNotifier
{
    private readonly string $defaultLocale;

    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        protected ProposalUrlResolver $proposalUrlResolver,
        RouterInterface $router,
        private readonly RequestStack $requestStack,
        LocaleResolver $localeResolver,
        private readonly UserRepository $userRepository,
        private readonly ProposalRevisionRepository $proposalRevisionRepository,
        private readonly SiteColorRepository $siteColorRepository
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
        $this->defaultLocale = $localeResolver->getDefaultLocaleCodeForRequest();
    }

    public function onCreate(ProposalRevision $revision, Proposal $proposal)
    {
        $otherRevisions = $this->proposalRevisionRepository->getRevisionsInPendingNotExpired(
            proposal: $proposal,
            revision: $revision
        );
        $btnColor = $this->siteColorRepository
            ->findOneByKeyname('color.btn.primary.bg')
            ->getValue()
        ;
        $contributor = $proposal->getContributor();
        if (null === $contributor) {
            throw new \RuntimeException(message: 'Proposal author must not be null to send proposal revision creation email.');
        }

        $btnTextColor = $this->siteColorRepository->findOneByKeyname('color.btn.text')->getValue();
        $this->mailer->createAndSendMessage(
            type: ProposalRevisionMessage::class,
            element: $revision,
            params: [
                'revisions' => $otherRevisions,
                'btnColor' => $btnColor,
                'btnTextColor' => $btnTextColor,
                'local' => $this->defaultLocale,
                'proposalURL' => $this->getProposalUrl(proposal: $proposal, contributor: $contributor),
            ],
            recipient: $contributor,
            recipientEmail: $contributor->getEmail(),
            replyTo: $revision->getAuthor()?->getEmail()
        );
    }

    public function onUpdate(array $revisions, Proposal $proposal, string $revisedAt)
    {
        $btnColor = $this->siteColorRepository
            ->findOneByKeyname('color.btn.primary.bg')
            ->getValue()
        ;
        $btnTextColor = $this->siteColorRepository->findOneByKeyname('color.btn.text')->getValue();
        $usersToSendNotification = $this->userRepository->getAssignedUsersOnProposal(
            proposal: $proposal,
            revisedAt: $revisedAt
        );
        $ids = [];

        foreach ($usersToSendNotification as $key => $user2) {
            $ids[$key] = $user2['assignedUser'];
        }
        $usersToSendNotification = $this->userRepository->findById($ids);

        foreach ($usersToSendNotification as $user) {
            $this->mailer->createAndSendMessage(
                type: ProposalRevisionRevisedMessage::class,
                element: $proposal,
                params: [
                    'revisions' => $revisions,
                    'btnColor' => $btnColor,
                    'btnTextColor' => $btnTextColor,
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        proposal: $proposal,
                        requestStack: $this->requestStack
                    ),
                ],
                recipient: $user
            );
        }
    }

    private function getProposalUrl(Proposal $proposal, ContributorInterface $contributor): string
    {
        $proposalUrl = $this->proposalUrlResolver->__invoke(proposal: $proposal, requestStack: $this->requestStack);

        if ($contributor instanceof User) {
            return $proposalUrl;
        }

        $separator = str_contains(haystack: $proposalUrl, needle: '?') ? '&' : '?';

        return sprintf('%s%stoken=%s', $proposalUrl, $separator, $proposal->getEmailToken());
    }
}
