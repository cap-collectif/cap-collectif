<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Enum\ProposalPublicationStatus;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalAdminUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\AnalysisPublicationMessage;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\AssessmentPublicationMessage;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\DecisionPublicationAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\DecisionPublicationMessage;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\LastAnalysisPublicationMessage;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\ProposalDeleteMessage;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\ProposalUpdateMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalAknowledgeCreateMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalAknowledgeUpdateMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalCreateAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalDeleteAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalModerationPendingAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalModerationPublicationMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalOfficialAnswerMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalStatusChangeMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalUpdateAdminMessage;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ProposalNotifier extends BaseNotifier
{
    private readonly string $defaultLocale;

    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        protected ProposalAdminUrlResolver $proposalAdminUrlResolver,
        protected ProposalUrlResolver $proposalUrlResolver,
        protected UrlResolver $urlResolver,
        RouterInterface $router,
        private readonly TranslatorInterface $translator,
        private readonly UserUrlResolver $userUrlResolver,
        private readonly RequestStack $requestStack,
        LocaleResolver $localeResolver,
        private readonly UserRepository $userRepository
    ) {
        parent::__construct($mailer, $siteParams, $router, $localeResolver);
        $this->defaultLocale = $localeResolver->getDefaultLocaleCodeForRequest();
    }

    public function onCreate(Proposal $proposal)
    {
        $author = $proposal->getAuthor();
        if ($proposal->requiresPriorModeration()) {
            if (
                $author
                && $author->isEmailConfirmed()
                && ProposalPublicationStatus::MODERATED === $proposal->getPublicationStatus()
            ) {
                $this->mailer->createAndSendMessage(
                    type: ProposalModerationPendingAdminMessage::class,
                    element: $proposal,
                    params: [
                        'proposalURL' => $this->proposalUrlResolver->__invoke(proposal: $proposal, requestStack: $this->requestStack),
                        'adminURL' => $this->proposalAdminUrlResolver->getEditUrl(proposal: $proposal),
                        'baseURL' => $this->getBaseUrl(),
                        'siteName' => $this->getSiteName(),
                        'siteURL' => $this->getSiteUrl(),
                        'platformName' => $this->getSiteName(),
                        'timezone' => $this->siteParams->getValue(key: 'global.timezone'),
                    ],
                    recipient: null,
                    recipientEmail: $this->siteParams->getValue(key: 'admin.mail.notifications.receive_address')
                );
            }

            return;
        }

        if (
            !$proposal->isWaitingForPriorModeration()
            && !$proposal->isDraft()
            && $proposal->getProposalForm()->isNotifyingOnCreate()
        ) {
            $this->mailer->createAndSendMessage(
                ProposalCreateAdminMessage::class,
                $proposal,
                [
                    'proposal' => $proposal,
                    'proposalSummary' => $proposal->getSummary()
                        ?? $this->translator->trans('project.votes.widget.no_value'),
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        $proposal,
                        $this->requestStack
                    ),
                    'adminURL' => $this->proposalAdminUrlResolver->getEditUrl($proposal),
                    'authorURL' => $author instanceof User ? $this->userUrlResolver->__invoke($author) : '',
                ],
                null,
                $this->getRecipientEmail($proposal)
            );
        }

        if (
            !$proposal->isWaitingForPriorModeration()
            && !$proposal->isDraft()
            && $proposal->getProposalForm()->isAllowAknowledge()
            && null !== $author->getEmail()
        ) {
            $stepUrl = $this->urlResolver->getStepUrl($proposal->getStep(), true);
            $confirmationUrl = null;

            if (!$author->isEmailConfirmed()) {
                $confirmationUrl = $this->router->generate(
                    'account_confirm_email',
                    [
                        'token' => $author->getConfirmationToken(),
                    ],
                    UrlGeneratorInterface::ABSOLUTE_URL
                );
            }

            $this->mailer->createAndSendMessage(
                ProposalAknowledgeCreateMessage::class,
                $proposal,
                [
                    'stepURL' => $stepUrl,
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        $proposal,
                        $this->requestStack
                    ),
                    'proposalShowUrl' => $this->proposalUrlResolver->__invoke(
                        $proposal,
                        $this->requestStack
                    ),
                    'proposalEditURL' => $this->proposalUrlResolver->__invoke(
                        $proposal,
                        $this->requestStack,
                        emailToken: $author instanceof Participant ? $proposal->getEmailToken() : '',
                    ),
                    'confirmationURL' => $confirmationUrl,
                    'proposalPublishedDate' => $proposal->getPublishedAt()?->format('j F Y'),
                    'proposalPublishedDateTime' => $proposal->getPublishedAt()?->format('H\hi'),
                    'platformName' => $this->siteParams->getValue('global.site.fullname'),
                ],
                $author
            );
        }
    }

    public function onDelete(
        Proposal $proposal,
        ?User $supervisor = null,
        ?User $decisionMaker = null
    ) {
        if ($proposal->requiresPriorModeration()) {
            return;
        }

        if (
            $proposal->getProposalForm()->getNotificationsConfiguration()
            && $proposal
                ->getProposalForm()
                ->getNotificationsConfiguration()
                ->isOnDelete()
            && !$proposal->isWaitingForPriorModeration()
            && !$proposal->isDraft()
        ) {
            $this->mailer->createAndSendMessage(
                ProposalDeleteAdminMessage::class,
                $proposal,
                [
                    'proposal' => $proposal,
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        $proposal,
                        $this->requestStack
                    ),
                    'adminURL' => $this->proposalAdminUrlResolver->getEditUrl($proposal),
                    'authorURL' => $this->userUrlResolver->__invoke($proposal->getAuthor()),
                ],
                null,
                $this->getRecipientEmail($proposal)
            );
        }

        $this->notifyAllAnalystsOnDelete($proposal, $supervisor, $decisionMaker);
    }

    public function onModerationPublication(Proposal $proposal): void
    {
        $author = $proposal->getAuthor();
        if (null === $author->getEmail()) {
            return;
        }

        $this->mailer->createAndSendMessage(
            type: ProposalModerationPublicationMessage::class,
            element: $proposal,
            params: [
                'proposalURL' => $this->getModerationPublicationProposalUrl(proposal: $proposal),
                'baseURL' => $this->getBaseUrl(),
                'siteName' => $this->getSiteName(),
                'siteURL' => $this->getSiteUrl(),
                'platformName' => $this->getSiteName(),
            ],
            recipient: $author
        );
    }

    public function onUpdate(Proposal $proposal, \DateTimeInterface $updateDateTime)
    {
        if ($proposal->requiresPriorModeration()) {
            return;
        }

        if (
            !$proposal->isWaitingForPriorModeration()
            && !$proposal->isDraft()
            && $proposal
                ->getProposalForm()
                ->getNotificationsConfiguration()
                ->isOnUpdate()
        ) {
            $this->mailer->createAndSendMessage(
                ProposalUpdateAdminMessage::class,
                $proposal,
                [
                    'proposal' => $proposal,
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        $proposal,
                        $this->requestStack
                    ),
                    'adminURL' => $this->proposalAdminUrlResolver->getEditUrl($proposal),
                    'authorURL' => $this->userUrlResolver->__invoke($proposal->getAuthor()),
                ],
                null,
                $this->getRecipientEmail($proposal)
            );
        }

        if (
            !$proposal->isWaitingForPriorModeration()
            && !$proposal->isDraft()
            && $proposal->getProposalForm()->isAllowAknowledge()
        ) {
            $stepUrl = $this->urlResolver->getStepUrl($proposal->getStep(), true);
            $confirmationUrl = '';
            if (!$proposal->getAuthor()->isEmailConfirmed()) {
                $confirmationUrl = $this->router->generate(
                    'account_confirm_email',
                    [
                        'token' => $proposal->getAuthor()->getConfirmationToken(),
                    ],
                    true
                );
            }

            $this->mailer->createAndSendMessage(
                ProposalAknowledgeUpdateMessage::class,
                $proposal,
                [
                    'stepURL' => $stepUrl,
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        $proposal,
                        $this->requestStack
                    ),
                    'proposalShowUrl' => $this->proposalUrlResolver->__invoke(
                        $proposal,
                        $this->requestStack
                    ),
                    'proposalEditURL' => $this->proposalUrlResolver->__invoke(
                        $proposal,
                        $this->requestStack
                    ),
                    'confirmationURL' => $confirmationUrl,
                    'proposalPublishedDate' => $proposal->getPublishedAt()?->format('j F Y'),
                    'proposalPublishedDateTime' => $proposal->getPublishedAt()?->format('H\hi'),
                    'platformName' => $this->siteParams->getValue('global.site.fullname'),
                ],
                $proposal->getAuthor()
            );
        }

        $this->notifyAllAnalystsOnUpdate($proposal, $updateDateTime);
    }

    public function onUpdateStatus(Proposal $proposal, \DateTime $date): void
    {
        $this->mailer->createAndSendMessage(
            ProposalStatusChangeMessage::class,
            $proposal,
            [
                'proposalURL' => $this->proposalUrlResolver->__invoke(
                    $proposal,
                    $this->requestStack
                ),
                'date' => $date,
                'timezone' => $this->siteParams->getValue('global.timezone'),
                'locale' => $this->siteParams->getDefaultLocale(), // todo replace by author locale
            ],
            $proposal->getAuthor()
        );
    }

    public function onOfficialAnswer(Proposal $proposal, $post)
    {
        $this->mailer->createAndSendMessage(
            ProposalOfficialAnswerMessage::class,
            $proposal,
            ['post' => $post],
            $proposal->getAuthor()
        );
    }

    public function onAnalysisPublication(
        Proposal $proposal,
        \DateTime $date,
        ProposalAnalysis $analysis
    ): void {
        $params = [
            'proposal' => $proposal,
            'proposalUrl' => $this->proposalUrlResolver->__invoke($proposal, $this->requestStack),
            'analyst' => $analysis->getUpdatedBy(),
            'analystUrl' => $this->userUrlResolver->__invoke($analysis->getUpdatedBy()),
            'adminURL' => $this->proposalAdminUrlResolver->getEditUrl($proposal),
            'publicationDate' => $date,
        ];

        if ($proposal->getSupervisor()) {
            $this->mailer->createAndSendMessage(
                AnalysisPublicationMessage::class,
                $proposal,
                $params,
                $proposal->getSupervisor()
            );
        }
        if ($proposal->getDecisionMaker()) {
            $this->mailer->createAndSendMessage(
                AnalysisPublicationMessage::class,
                $proposal,
                $params,
                $proposal->getDecisionMaker()
            );
        }
    }

    public function onLastAnalysisPublication(Proposal $proposal): void
    {
        $params = [
            'proposal' => $proposal,
            'proposalUrl' => $this->proposalUrlResolver->__invoke($proposal, $this->requestStack),
            'adminURL' => $this->proposalAdminUrlResolver->getEditUrl($proposal),
        ];
        foreach ($proposal->getAnalyses() as $analysis) {
            $analysis->getUpdatedBy()->url = $this->userUrlResolver->__invoke(
                $analysis->getUpdatedBy()
            );
        }
        if ($proposal->getSupervisor()) {
            $this->mailer->createAndSendMessage(
                LastAnalysisPublicationMessage::class,
                $proposal,
                $params,
                $proposal->getSupervisor()
            );
        }
        if ($proposal->getDecisionMaker()) {
            $this->mailer->createAndSendMessage(
                LastAnalysisPublicationMessage::class,
                $proposal,
                $params,
                $proposal->getDecisionMaker()
            );
        }
    }

    public function onAssessmentPublication(Proposal $proposal, \DateTime $date): void
    {
        if ($proposal->getDecisionMaker()) {
            $params = [
                'proposal' => $proposal,
                'proposalUrl' => $this->proposalUrlResolver->__invoke(
                    $proposal,
                    $this->requestStack
                ),
                'supervisorUrl' => $this->userUrlResolver->__invoke($proposal->getSupervisor()),
                'adminURL' => $this->proposalAdminUrlResolver->getEditUrl($proposal),
                'publicationDate' => $date,
            ];
            $this->mailer->createAndSendMessage(
                AssessmentPublicationMessage::class,
                $proposal,
                $params,
                $proposal->getDecisionMaker()
            );
        }
    }

    public function onDecisionPublication(Proposal $proposal, \DateTime $date): void
    {
        $params = [
            'proposal' => $proposal,
            'proposalUrl' => $this->proposalUrlResolver->__invoke($proposal, $this->requestStack),
            'decisionMakerUrl' => $this->userUrlResolver->__invoke($proposal->getDecisionMaker()),
            'adminURL' => $this->proposalAdminUrlResolver->getEditUrl($proposal),
            'publicationDate' => $date,
        ];
        $this->mailer->createAndSendMessage(
            DecisionPublicationAdminMessage::class,
            $proposal,
            $params
        );
        foreach ($this->userRepository->getAllAdmin() as $admin) {
            if ($admin->isConsentInternalCommunication()) {
                $this->mailer->createAndSendMessage(
                    DecisionPublicationMessage::class,
                    $proposal,
                    $params,
                    $admin
                );
            }
        }
        if ($proposal->getSupervisor()) {
            $this->mailer->createAndSendMessage(
                DecisionPublicationMessage::class,
                $proposal,
                $params,
                $proposal->getSupervisor()
            );
        }
        foreach ($proposal->getAnalysts() as $analyst) {
            $this->mailer->createAndSendMessage(
                DecisionPublicationMessage::class,
                $proposal,
                $params,
                $analyst
            );
        }
    }

    private function getModerationPublicationProposalUrl(Proposal $proposal): string
    {
        $proposalUrl = $this->proposalUrlResolver->__invoke(proposal: $proposal, requestStack: $this->requestStack);

        if ($proposal->getAuthor() instanceof User) {
            return $proposalUrl;
        }

        $separator = str_contains(haystack: $proposalUrl, needle: '?') ? '&' : '?';

        return sprintf('%s%stoken=%s', $proposalUrl, $separator, $proposal->getEmailToken());
    }

    private function notifyAllAnalystsOnDelete(
        Proposal $proposal,
        ?User $supervisor,
        ?User $decisionMaker
    ): void {
        $params = [
            'baseUrl' => $this->router->generate(
                'app_homepage',
                [],
                UrlGeneratorInterface::ABSOLUTE_URL
            ),
            'isDeleted' => true,
            'updateDate' => $proposal->getDeletedAt()->format('d/m/Y'),
            'updateTime' => $proposal->getDeletedAt()->format('H:i:s'),
        ];

        if ($decisionMaker) {
            $this->notifyOneAnalyst($proposal, $params, $decisionMaker);
        }
        if ($supervisor) {
            $this->notifyOneAnalyst($proposal, $params, $supervisor);
        }
        foreach ($proposal->getAnalysts() as $analyst) {
            $this->notifyOneAnalyst($proposal, $params, $analyst);
        }
    }

    private function notifyAllAnalystsOnUpdate(
        Proposal $proposal,
        \DateTimeInterface $updateDateTime
    ): void {
        $params = [
            'baseUrl' => $this->router->generate(
                'app_homepage',
                [],
                UrlGeneratorInterface::ABSOLUTE_URL
            ),
            'proposalUrl' => $this->proposalUrlResolver->__invoke($proposal, $this->requestStack),
            'updateDate' => $updateDateTime->format('d/m/Y'),
            'updateTime' => $updateDateTime->format('H:i:s'),
            'isDeleted' => false,
        ];

        if ($proposal->getDecisionMaker()) {
            $this->notifyOneAnalyst($proposal, $params, $proposal->getDecisionMaker());
        }
        if ($proposal->getSupervisor()) {
            $this->notifyOneAnalyst($proposal, $params, $proposal->getSupervisor());
        }
        foreach ($proposal->getAnalysts() as $analyst) {
            $this->notifyOneAnalyst($proposal, $params, $analyst);
        }
    }

    private function notifyOneAnalyst(Proposal $proposal, array $params, User $analyst): void
    {
        $messageType = $params['isDeleted']
            ? ProposalDeleteMessage::class
            : ProposalUpdateMessage::class;
        $this->mailer->createAndSendMessage($messageType, $proposal, $params, $analyst);
    }

    private function getRecipientEmail(Proposal $proposal): ?string
    {
        $owner = $proposal->getProposalForm()->getOwner();

        if ($owner instanceof User && $owner->isAdmin()) {
            return null;
        }

        return $proposal->getProposalForm()->getNotificationsConfiguration()->getEmail();
    }
}
