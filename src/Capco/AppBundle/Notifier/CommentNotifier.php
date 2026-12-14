<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\EventListener\CommentSubscriber;
use Capco\AppBundle\GraphQL\Resolver\Comment\CommentShowUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserDisableNotificationsUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserShowNotificationsPreferencesUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserShowUrlBySlugResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Comment\CommentConfirmAnonymousEmailMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentCreateAdminAnonymousMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentCreateAdminMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentCreateAuthorAnonymousMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentCreateAuthorMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentDeleteAdminAnonymousMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentDeleteAdminMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentModerationApprovedMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentModerationNotifAdminMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentModerationRejectedMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentUpdateAdminAnonymousMessage;
use Capco\AppBundle\Mailer\Message\Comment\CommentUpdateAdminMessage;
use Capco\AppBundle\Manager\CommentResolver;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class CommentNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        protected CommentResolver $commentResolver,
        protected UserUrlResolver $userUrlResolver,
        protected UserShowNotificationsPreferencesUrlResolver $userShowNotificationsPreferencesUrlResolver,
        protected UserDisableNotificationsUrlResolver $userDisableNotificationsUrlResolver,
        protected UserShowUrlBySlugResolver $userShowUrlBySlugResolver,
        protected TranslatorInterface $translator,
        protected CommentShowUrlResolver $commentShowUrlResolver,
        RouterInterface $router,
        LocaleResolver $localeResolver,
        private readonly Manager $manager
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function onCreate(Comment $comment)
    {
        if ($comment instanceof ProposalComment) {
            $isAnonymous = null === $comment->getAuthor();
            $objectType = $comment->getProposal()->getProposalForm()->getObjectType();

            if (
                $comment
                    ->getProposal()
                    ->getProposalForm()
                    ->isNotifyingCommentOnCreate()
            ) {
                if ($isAnonymous) {
                    if (empty($comment->getAuthorName())) {
                        $author = $this->translator->trans(id: 'anonymous-user', parameters: [], domain: 'CapcoAppBundle');
                        $comment->setAuthorName(authorName: $author);
                    }

                    $this->mailer->createAndSendMessage(
                        type: CommentCreateAdminAnonymousMessage::class,
                        element: $comment,
                        params: [
                            'comment' => $comment,
                            'commentURL' => $this->commentShowUrlResolver->__invoke(comment: $comment),
                            'adminURL' => $this->commentResolver->getAdminUrl(comment: $comment, absolute: true),
                            'objectType' => $objectType,
                        ],
                        recipient: null,
                        recipientEmail: $comment
                            ->getProposal()
                            ->getProposalForm()
                            ->getNotificationsConfiguration()
                            ->getEmail()
                    );
                } else {
                    $this->mailer->createAndSendMessage(
                        type: CommentCreateAdminMessage::class,
                        element: $comment,
                        params: [
                            'comment' => $comment,
                            'commentURL' => $this->commentShowUrlResolver->__invoke(comment: $comment),
                            'adminURL' => $this->commentResolver->getAdminUrl(comment: $comment, absolute: true),
                            'authorURL' => $this->userUrlResolver->__invoke(user: $comment->getAuthor()),
                            'objectType' => $objectType,
                        ],
                        recipient: null,
                        recipientEmail: $comment
                            ->getProposal()
                            ->getProposalForm()
                            ->getNotificationsConfiguration()
                            ->getEmail()
                    );
                }
            }

            $isModerationEnabled = $this->manager->isActive(name: Manager::moderation_comment);
            if ($isModerationEnabled && $comment->isPending()) {
                return;
            }

            $user = $comment->getProposal()->getAuthor();
            if (
                $user->getNotificationsConfiguration()->isOnProposalCommentMail()
                && $user !== $comment->getAuthor()
            ) {
                if ($isAnonymous) {
                    if (empty($comment->getAuthorName())) {
                        $author = $this->translator->trans(id: 'anonymous-user', parameters: [], domain: 'CapcoAppBundle');
                        $comment->setAuthorName(authorName: $author);
                    }
                    $this->mailer->createAndSendMessage(
                        type: CommentCreateAuthorAnonymousMessage::class,
                        element: $comment,
                        params: [
                            'elementURL' => $this->commentShowUrlResolver->__invoke(comment: $comment),
                            'disableNotificationURL' => $this->userDisableNotificationsUrlResolver->__invoke(
                                user: $user
                            ),
                            'notificationURL' => $this->userShowNotificationsPreferencesUrlResolver->__invoke(),
                            'objectType' => $objectType,
                        ],
                        recipient: $user
                    );
                } else {
                    $this->mailer->createAndSendMessage(
                        type: CommentCreateAuthorMessage::class,
                        element: $comment,
                        params: [
                            'userURL' => $this->userDisableNotificationsUrlResolver->__invoke(
                                user: $user
                            ),
                            'elementURL' => $this->commentShowUrlResolver->__invoke(comment: $comment),
                            'disableNotificationURL' => $this->userDisableNotificationsUrlResolver->__invoke(
                                user: $user
                            ),
                            'notificationURL' => $this->userShowNotificationsPreferencesUrlResolver->__invoke(),
                            'objectType' => $objectType,
                        ],
                        recipient: $user
                    );
                }
            }
        }
    }

    /**
     * @param array $comment
     *                       The comment is an array because a Comment entity doesn't have soft delete
     *                       The array looks like this :
     *                       [
     *                       'username' => string,
     *                       'notifying' => boolean,
     *                       'anonymous' => boolean,
     *                       'notifyTo' => CommentSubscriber::NOTIFY_TO_ADMIN | CommentSubscriber::NOTIFY_TO_USER,
     *                       'userSlug' => string | null,
     *                       'body' => string,
     *                       'proposal' => string,
     *                       'projectSlug' => string,
     *                       'stepSlug' => string,
     *                       'proposalSlug' => string,
     *                       'proposalFormNotificationEmail' => string | null,
     *                       'objectType' => string
     *                       ]
     */
    public function onDelete(array $comment)
    {
        if ($comment['notifying']) {
            switch ($comment['notifyTo']) {
                case CommentSubscriber::NOTIFY_TO_ADMIN:
                    if ($comment['anonymous']) {
                        if (empty($comment['username'])) {
                            $author = $this->translator->trans(
                                id: 'anonymous-user',
                                parameters: [],
                                domain: 'CapcoAppBundle'
                            );
                            $comment['username'] = $author;
                        }

                        $this->mailer->createAndSendMessage(
                            type: CommentDeleteAdminAnonymousMessage::class,
                            element: null,
                            params: [
                                'comment' => $comment,
                                'proposalURL' => $this->resolveProposalUrlBySlugs(
                                    projectSlug: $comment['projectSlug'],
                                    stepSlug: $comment['stepSlug'],
                                    proposalSlug: $comment['proposalSlug']
                                ),
                            ],
                            recipient: null,
                            recipientEmail: $comment['proposalFormNotificationEmail']
                        );
                    } else {
                        $this->mailer->createAndSendMessage(
                            type: CommentDeleteAdminMessage::class,
                            element: null,
                            params: [
                                'comment' => $comment,
                                'authorURL' => $this->userShowUrlBySlugResolver->__invoke(
                                    slug: $comment['userSlug']
                                ),
                                'proposalURL' => $this->resolveProposalUrlBySlugs(
                                    projectSlug: $comment['projectSlug'],
                                    stepSlug: $comment['stepSlug'],
                                    proposalSlug: $comment['proposalSlug']
                                ),
                            ],
                            recipient: null,
                            recipientEmail: $comment['proposalFormNotificationEmail']
                        );
                    }

                    break;
            }
        }
    }

    public function onUpdate(Comment $comment)
    {
        if ($comment instanceof ProposalComment) {
            $isAnonymous = null === $comment->getAuthor();
            $objectType = $comment->getProposal()->getProposalForm()->getObjectType();

            if (
                $comment
                    ->getProposal()
                    ->getProposalForm()
                    ->isNotifyingCommentOnUpdate()
            ) {
                if ($isAnonymous) {
                    if (empty($comment->getAuthorName())) {
                        $author = $this->translator->trans(id: 'anonymous-user', parameters: [], domain: 'CapcoAppBundle');
                        $comment->setAuthorName(authorName: $author);
                    }

                    $this->mailer->createAndSendMessage(
                        type: CommentUpdateAdminAnonymousMessage::class,
                        element: $comment,
                        params: [
                            'comment' => $comment,
                            'commentURL' => $this->commentShowUrlResolver->__invoke(comment: $comment),
                            'adminURL' => $this->commentResolver->getAdminUrl(comment: $comment, absolute: true),
                            'objectType' => $objectType,
                        ],
                        recipient: null,
                        recipientEmail: $comment
                            ->getProposal()
                            ->getProposalForm()
                            ->getNotificationsConfiguration()
                            ->getEmail()
                    );
                } else {
                    $this->mailer->createAndSendMessage(
                        type: CommentUpdateAdminMessage::class,
                        element: $comment,
                        params: [
                            'comment' => $comment,
                            'commentURL' => $this->commentShowUrlResolver->__invoke(comment: $comment),
                            'adminURL' => $this->commentResolver->getAdminUrl(comment: $comment, absolute: true),
                            'authorURL' => $this->userUrlResolver->__invoke(user: $comment->getAuthor()),
                            'objectType' => $objectType,
                        ],
                        recipient: null,
                        recipientEmail: $comment
                            ->getProposal()
                            ->getProposalForm()
                            ->getNotificationsConfiguration()
                            ->getEmail()
                    );
                }
            }
        }
    }

    public function onConfirmAnonymousEmail(Comment $comment)
    {
        $params = [
            'organizationName' => $this->siteParams->getValue(key: 'global.site.organization_name'),
            'confirmAddressLink' => $this->router->generate(
                name: 'comment_confirm_email',
                parameters: ['token' => $comment->getConfirmationToken()],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            ),
        ];

        $this->mailer->createAndSendMessage(
            type: CommentConfirmAnonymousEmailMessage::class,
            element: $comment,
            params: $params,
            recipient: null,
            recipientEmail: $comment->getAuthorEmail()
        );
    }

    public function onModerationApproved(Comment $comment)
    {
        $authorEmail = $comment->getAuthor()
            ? $comment->getAuthor()->getEmail()
            : $comment->getAuthorEmail();

        if (!$authorEmail) {
            return;
        }

        $params = [
            'organizationName' => $this->siteParams->getValue(key: 'global.site.organization_name'),
            'commentUrl' => $this->commentShowUrlResolver->__invoke(comment: $comment),
        ];

        $this->mailer->createAndSendMessage(
            type: CommentModerationApprovedMessage::class,
            element: $comment,
            params: $params,
            recipient: null,
            recipientEmail: $authorEmail
        );
    }

    public function onModerationRejected(Comment $comment): void
    {
        $authorEmail = $comment->getAuthor()
            ? $comment->getAuthor()->getEmail()
            : $comment->getAuthorEmail();

        if (!$authorEmail) {
            return;
        }

        $params = [
            'organizationName' => $this->siteParams->getValue(key: 'global.site.organization_name'),
        ];

        $this->mailer->createAndSendMessage(
            type: CommentModerationRejectedMessage::class,
            element: $comment,
            params: $params,
            recipient: null,
            recipientEmail: $authorEmail
        );
    }

    public function onModerationNotifAdmin(Comment $comment): void
    {
        $commentAdminUrl = $this->router->generate(
            name: 'admin_capco_app_comment_edit',
            parameters: ['id' => $comment->getId()],
            referenceType: RouterInterface::ABSOLUTE_URL
        );
        $params = [
            'organizationName' => $this->siteParams->getValue(key: 'global.site.organization_name'),
            'commentAdminUrl' => $commentAdminUrl,
        ];

        $this->mailer->createAndSendMessage(
            type: CommentModerationNotifAdminMessage::class,
            element: $comment,
            params: $params
        );
    }

    private function resolveProposalUrlBySlugs(
        string $projectSlug,
        string $stepSlug,
        string $proposalSlug
    ): ?string {
        return $this->router->generate(
            name: 'app_project_show_proposal',
            parameters: compact('projectSlug', 'stepSlug', 'proposalSlug'),
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );
    }
}
