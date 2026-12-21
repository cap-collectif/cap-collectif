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
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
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
                type: ProposalCreateAdminMessage::class,
                element: $proposal,
                params: [
                    'proposal' => $proposal,
                    'proposalSummary' => $proposal->getSummary()
                        ?? $this->translator->trans(id: 'project.votes.widget.no_value'),
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        proposal: $proposal,
                        requestStack: $this->requestStack
                    ),
                    'adminURL' => $this->proposalAdminUrlResolver->getEditUrl(proposal: $proposal),
                    'authorURL' => $author instanceof User ? $this->userUrlResolver->__invoke(user: $author) : '',
                ],
                recipient: null,
                recipientEmail: $this->getRecipientEmail(proposal: $proposal)
            );
        }

        if (
            !$proposal->isWaitingForPriorModeration()
            && !$proposal->isDraft()
            && $proposal->getProposalForm()->isAllowAknowledge()
            && null !== $author->getEmail()
        ) {
            $stepUrl = $this->urlResolver->getStepUrl(step: $proposal->getStep(), absolute: true);
            $confirmationUrl = null;

            if (!$author->isEmailConfirmed()) {
                $confirmationUrl = $this->router->generate(
                    name: 'account_confirm_email',
                    parameters: [
                        'token' => $author->getConfirmationToken(),
                    ],
                    referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                );
            }

            $this->mailer->createAndSendMessage(
                type: ProposalAknowledgeCreateMessage::class,
                element: $proposal,
                params: [
                    'stepURL' => $stepUrl,
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        proposal: $proposal,
                        requestStack: $this->requestStack
                    ),
                    'proposalShowUrl' => $this->proposalUrlResolver->__invoke(
                        proposal: $proposal,
                        requestStack: $this->requestStack
                    ),
                    'proposalEditURL' => $this->proposalUrlResolver->__invoke(
                        proposal: $proposal,
                        requestStack: $this->requestStack,
                        emailToken: $author instanceof Participant ? $proposal->getEmailToken() : '',
                    ),
                    'confirmationURL' => $confirmationUrl,
                    'proposalPublishedDate' => $proposal->getPublishedAt()?->format(format: 'j F Y'),
                    'proposalPublishedDateTime' => $proposal->getPublishedAt()?->format(format: 'H\hi'),
                    'platformName' => $this->siteParams->getValue(key: 'global.site.fullname'),
                ],
                recipient: $author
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
                type: ProposalDeleteAdminMessage::class,
                element: $proposal,
                params: [
                    'proposal' => $proposal,
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        proposal: $proposal,
                        requestStack: $this->requestStack
                    ),
                    'adminURL' => $this->proposalAdminUrlResolver->getEditUrl(proposal: $proposal),
                    'authorURL' => $this->userUrlResolver->__invoke(user: $proposal->getAuthor()),
                ],
                recipient: null,
                recipientEmail: $this->getRecipientEmail(proposal: $proposal)
            );
        }

        $this->notifyAllAnalystsOnDelete(proposal: $proposal, supervisor: $supervisor, decisionMaker: $decisionMaker);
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
                type: ProposalUpdateAdminMessage::class,
                element: $proposal,
                params: [
                    'proposal' => $proposal,
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        proposal: $proposal,
                        requestStack: $this->requestStack
                    ),
                    'adminURL' => $this->proposalAdminUrlResolver->getEditUrl(proposal: $proposal),
                    'authorURL' => $this->userUrlResolver->__invoke(user: $proposal->getAuthor()),
                ],
                recipient: null,
                recipientEmail: $this->getRecipientEmail(proposal: $proposal)
            );
        }

        if (
            !$proposal->isWaitingForPriorModeration()
            && !$proposal->isDraft()
            && $proposal->getProposalForm()->isAllowAknowledge()
        ) {
            $stepUrl = $this->urlResolver->getStepUrl(step: $proposal->getStep(), absolute: true);
            $confirmationUrl = '';
            if (!$proposal->getAuthor()->isEmailConfirmed()) {
                $confirmationUrl = $this->router->generate(
                    name: 'account_confirm_email',
                    parameters: [
                        'token' => $proposal->getAuthor()->getConfirmationToken(),
                    ],
                    referenceType: true
                );
            }

            $this->mailer->createAndSendMessage(
                type: ProposalAknowledgeUpdateMessage::class,
                element: $proposal,
                params: [
                    'stepURL' => $stepUrl,
                    'proposalURL' => $this->proposalUrlResolver->__invoke(
                        proposal: $proposal,
                        requestStack: $this->requestStack
                    ),
                    'proposalShowUrl' => $this->proposalUrlResolver->__invoke(
                        proposal: $proposal,
                        requestStack: $this->requestStack
                    ),
                    'proposalEditURL' => $this->proposalUrlResolver->__invoke(
                        proposal: $proposal,
                        requestStack: $this->requestStack
                    ),
                    'confirmationURL' => $confirmationUrl,
                    'proposalPublishedDate' => $proposal->getPublishedAt()?->format(format: 'j F Y'),
                    'proposalPublishedDateTime' => $proposal->getPublishedAt()?->format(format: 'H\hi'),
                    'platformName' => $this->siteParams->getValue(key: 'global.site.fullname'),
                ],
                recipient: $proposal->getAuthor()
            );
        }

        $this->notifyAllAnalystsOnUpdate(proposal: $proposal, updateDateTime: $updateDateTime);
    }

    public function onUpdateStatus(Proposal $proposal, \DateTime $date): void
    {
        $this->mailer->createAndSendMessage(
            type: ProposalStatusChangeMessage::class,
            element: $proposal,
            params: [
                'proposalURL' => $this->proposalUrlResolver->__invoke(
                    proposal: $proposal,
                    requestStack: $this->requestStack
                ),
                'date' => $date,
                'timezone' => $this->siteParams->getValue(key: 'global.timezone'),
                'locale' => $this->siteParams->getDefaultLocale(), // todo replace by author locale
            ],
            recipient: $proposal->getAuthor()
        );
    }

    public function onOfficialAnswer(Proposal $proposal, $post)
    {
        $this->mailer->createAndSendMessage(
            type: ProposalOfficialAnswerMessage::class,
            element: $proposal,
            params: ['post' => $post],
            recipient: $proposal->getAuthor()
        );
    }

    public function onAnalysisPublication(
        Proposal $proposal,
        \DateTime $date,
        ProposalAnalysis $analysis
    ): void {
        $params = [
            'proposal' => $proposal,
            'proposalUrl' => $this->proposalUrlResolver->__invoke(proposal: $proposal, requestStack: $this->requestStack),
            'analyst' => $analysis->getUpdatedBy(),
            'analystUrl' => $this->userUrlResolver->__invoke(user: $analysis->getUpdatedBy()),
            'adminURL' => $this->proposalAdminUrlResolver->getEditUrl(proposal: $proposal),
            'publicationDate' => $date,
        ];

        if ($proposal->getSupervisor()) {
            $this->mailer->createAndSendMessage(
                type: AnalysisPublicationMessage::class,
                element: $proposal,
                params: $params,
                recipient: $proposal->getSupervisor()
            );
        }
        if ($proposal->getDecisionMaker()) {
            $this->mailer->createAndSendMessage(
                type: AnalysisPublicationMessage::class,
                element: $proposal,
                params: $params,
                recipient: $proposal->getDecisionMaker()
            );
        }
    }

    public function onLastAnalysisPublication(Proposal $proposal): void
    {
        $params = [
            'proposal' => $proposal,
            'proposalUrl' => $this->proposalUrlResolver->__invoke(proposal: $proposal, requestStack: $this->requestStack),
            'adminURL' => $this->proposalAdminUrlResolver->getEditUrl(proposal: $proposal),
        ];
        foreach ($proposal->getAnalyses() as $analysis) {
            $analysis->getUpdatedBy()->url = $this->userUrlResolver->__invoke(
                user: $analysis->getUpdatedBy()
            );
        }
        if ($proposal->getSupervisor()) {
            $this->mailer->createAndSendMessage(
                type: LastAnalysisPublicationMessage::class,
                element: $proposal,
                params: $params,
                recipient: $proposal->getSupervisor()
            );
        }
        if ($proposal->getDecisionMaker()) {
            $this->mailer->createAndSendMessage(
                type: LastAnalysisPublicationMessage::class,
                element: $proposal,
                params: $params,
                recipient: $proposal->getDecisionMaker()
            );
        }
    }

    public function onAssessmentPublication(Proposal $proposal, \DateTime $date): void
    {
        if ($proposal->getDecisionMaker()) {
            $params = [
                'proposal' => $proposal,
                'proposalUrl' => $this->proposalUrlResolver->__invoke(
                    proposal: $proposal,
                    requestStack: $this->requestStack
                ),
                'supervisorUrl' => $this->userUrlResolver->__invoke(user: $proposal->getSupervisor()),
                'adminURL' => $this->proposalAdminUrlResolver->getEditUrl(proposal: $proposal),
                'publicationDate' => $date,
            ];
            $this->mailer->createAndSendMessage(
                type: AssessmentPublicationMessage::class,
                element: $proposal,
                params: $params,
                recipient: $proposal->getDecisionMaker()
            );
        }
    }

    public function onDecisionPublication(Proposal $proposal, \DateTime $date): void
    {
        $params = [
            'proposal' => $proposal,
            'proposalUrl' => $this->proposalUrlResolver->__invoke(proposal: $proposal, requestStack: $this->requestStack),
            'decisionMakerUrl' => $this->userUrlResolver->__invoke(user: $proposal->getDecisionMaker()),
            'adminURL' => $this->proposalAdminUrlResolver->getEditUrl(proposal: $proposal),
            'publicationDate' => $date,
        ];
        $this->mailer->createAndSendMessage(
            type: DecisionPublicationAdminMessage::class,
            element: $proposal,
            params: $params
        );
        foreach ($this->userRepository->getAllAdmin() as $admin) {
            if ($admin->isConsentInternalCommunication()) {
                $this->mailer->createAndSendMessage(
                    type: DecisionPublicationMessage::class,
                    element: $proposal,
                    params: $params,
                    recipient: $admin
                );
            }
        }
        if ($proposal->getSupervisor()) {
            $this->mailer->createAndSendMessage(
                type: DecisionPublicationMessage::class,
                element: $proposal,
                params: $params,
                recipient: $proposal->getSupervisor()
            );
        }
        foreach ($proposal->getAnalysts() as $analyst) {
            $this->mailer->createAndSendMessage(
                type: DecisionPublicationMessage::class,
                element: $proposal,
                params: $params,
                recipient: $analyst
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
                name: 'app_homepage',
                parameters: [],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            ),
            'isDeleted' => true,
            'updateDate' => $proposal->getDeletedAt()->format(format: 'd/m/Y'),
            'updateTime' => $proposal->getDeletedAt()->format(format: 'H:i:s'),
        ];

        if ($decisionMaker) {
            $this->notifyOneAnalyst(proposal: $proposal, params: $params, analyst: $decisionMaker);
        }
        if ($supervisor) {
            $this->notifyOneAnalyst(proposal: $proposal, params: $params, analyst: $supervisor);
        }
        foreach ($proposal->getAnalysts() as $analyst) {
            $this->notifyOneAnalyst(proposal: $proposal, params: $params, analyst: $analyst);
        }
    }

    private function notifyAllAnalystsOnUpdate(
        Proposal $proposal,
        \DateTimeInterface $updateDateTime
    ): void {
        $params = [
            'baseUrl' => $this->router->generate(
                name: 'app_homepage',
                parameters: [],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            ),
            'proposalUrl' => $this->proposalUrlResolver->__invoke(proposal: $proposal, requestStack: $this->requestStack),
            'updateDate' => $updateDateTime->format(format: 'd/m/Y'),
            'updateTime' => $updateDateTime->format(format: 'H:i:s'),
            'isDeleted' => false,
        ];

        if ($proposal->getDecisionMaker()) {
            $this->notifyOneAnalyst(proposal: $proposal, params: $params, analyst: $proposal->getDecisionMaker());
        }
        if ($proposal->getSupervisor()) {
            $this->notifyOneAnalyst(proposal: $proposal, params: $params, analyst: $proposal->getSupervisor());
        }
        foreach ($proposal->getAnalysts() as $analyst) {
            $this->notifyOneAnalyst(proposal: $proposal, params: $params, analyst: $analyst);
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    private function notifyOneAnalyst(Proposal $proposal, array $params, User $analyst): void
    {
        $messageType = $params['isDeleted']
            ? ProposalDeleteMessage::class
            : ProposalUpdateMessage::class;
        $this->mailer->createAndSendMessage(type: $messageType, element: $proposal, params: $params, recipient: $analyst);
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
