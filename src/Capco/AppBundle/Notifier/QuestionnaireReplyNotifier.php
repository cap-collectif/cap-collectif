<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Questionnaire\QuestionnaireAcknowledgeReplyCreateMessage;
use Capco\AppBundle\Mailer\Message\Questionnaire\QuestionnaireAcknowledgeReplyUpdateMessage;
use Capco\AppBundle\Mailer\Message\Questionnaire\QuestionnaireReplyAnonymousCreateAdminMessage;
use Capco\AppBundle\Mailer\Message\Questionnaire\QuestionnaireReplyAnonymousCreateConfirmMessage;
use Capco\AppBundle\Mailer\Message\Questionnaire\QuestionnaireReplyAnonymousDeleteAdminMessage;
use Capco\AppBundle\Mailer\Message\Questionnaire\QuestionnaireReplyAnonymousUpdateAdminMessage;
use Capco\AppBundle\Mailer\Message\Questionnaire\QuestionnaireReplyCreateAdminMessage;
use Capco\AppBundle\Mailer\Message\Questionnaire\QuestionnaireReplyDeleteAdminMessage;
use Capco\AppBundle\Mailer\Message\Questionnaire\QuestionnaireReplyUpdateAdminMessage;
use Capco\AppBundle\Repository\QuestionnaireRepository;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\AppBundle\Traits\FormatDateTrait;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class QuestionnaireReplyNotifier extends BaseNotifier
{
    use FormatDateTrait;
    final public const QUESTIONNAIRE_REPLY_CREATE_STATE = 'create';
    final public const QUESTIONNAIRE_REPLY_UPDATE_STATE = 'update';
    final public const QUESTIONNAIRE_REPLY_DELETE_STATE = 'delete';
    private readonly string $defaultLocale;

    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        RouterInterface $router,
        private readonly LoggerInterface $logger,
        LocaleResolver $localeResolver,
        private readonly QuestionnaireRepository $questionnaireRepository
    ) {
        $this->defaultLocale = $localeResolver->getDefaultLocaleCodeForRequest();
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function onCreate(Reply $reply): void
    {
        if (!$this->isValidReply(reply: $reply)) {
            return;
        }

        /** @var Questionnaire $questionnaire */
        $questionnaire = $reply->getQuestionnaire();

        /** @var QuestionnaireStep $questionnaireStep */
        $questionnaireStep = $questionnaire->getStep();
        if (!$reply->getPublishedAt()) {
            $this->logger->error(message: __METHOD__ . ' bad reply', context: [
                'cause' => sprintf('Reply %s dont have published date', $reply->getId()),
            ]);

            return;
        }

        $isAnonReply = $reply->isAnonymous();

        $userUrl = !$isAnonReply
            ? $this->router->generate(
                name: 'capco_user_profile_show_all',
                parameters: ['slug' => $reply->getAuthor()->getSlug(), '_locale' => $this->defaultLocale],
                referenceType: RouterInterface::ABSOLUTE_URL
            )
            : null;

        $configUrl = $this->router->generate(
            name: 'admin_capco_app_questionnaire_edit',
            parameters: ['id' => $questionnaire->getId(), '_locale' => $this->defaultLocale],
            referenceType: RouterInterface::ABSOLUTE_URL
        );
        $replyUrl = $this->router->generate(
            name: 'app_project_show_questionnaire_reply',
            parameters: [
                'projectSlug' => $questionnaireStep->getProject()->getSlug(),
                'stepSlug' => $questionnaireStep->getSlug(),
                'replyId' => GlobalId::toGlobalId(type: 'Reply', id: $reply->getId()),
            ],
            referenceType: RouterInterface::ABSOLUTE_URL
        );

        $params = [
            'date' => $this->getLongDate(
                dateTime: $reply->getPublishedAt(),
                locale: $this->defaultLocale,
                timezone: $this->siteParams->getValue(key: 'global.timezone')
            ),
            'time' => $this->getTime(dateTime: $reply->getPublishedAt()),
            'userURL' => $userUrl,
            'configURL' => $configUrl,
        ];

        if ($questionnaire->isNotifyResponseCreate()) {
            $messageType = $isAnonReply
                ? QuestionnaireReplyAnonymousCreateAdminMessage::class
                : QuestionnaireReplyCreateAdminMessage::class;

            $this->mailer->createAndSendMessage(
                type: $messageType,
                element: $reply,
                params: $params,
                recipient: null,
                recipientEmail: $this->getRecipientEmail(questionnaire: $questionnaire)
            );
        }

        if ($isAnonReply) {
            $this->confirmAnonymousEmail(replyAnonymous: $reply);
        } elseif ($questionnaire->isAcknowledgeReplies()) {
            if ($reply->getStep()) {
                $params['endDate'] = $reply->getStep()->getEndAt()
                    ? $this->getLongDate(
                        dateTime: $reply->getStep()->getEndAt(),
                        locale: $reply->getAuthor()->getLocale() ?? $this->defaultLocale,
                        timezone: $this->siteParams->getValue(key: 'global.timezone')
                    )
                    : null;
                $params['stepURL'] = $replyUrl;
                $params['date'] = $this->getLongDate(
                    dateTime: $reply->getPublishedAt(),
                    locale: $this->defaultLocale,
                    timezone: $this->siteParams->getValue(key: 'global.timezone')
                );
            }
            $this->mailer->createAndSendMessage(
                type: QuestionnaireAcknowledgeReplyCreateMessage::class,
                element: $reply,
                params: $params,
                recipient: $reply->getAuthor()
            );
        }
    }

    public function onUpdate(Reply $reply): void
    {
        if (!$this->isValidReply(reply: $reply)) {
            return;
        }

        /** @var Questionnaire $questionnaire */
        $questionnaire = $reply->getQuestionnaire();

        /** @var QuestionnaireStep $questionnaireStep */
        $questionnaireStep = $questionnaire->getStep();

        if (!$reply->getUpdatedAt()) {
            $this->logger->error(message: __METHOD__ . ' bad reply', context: [
                'cause' => sprintf('Reply %s dont have updated date', $reply->getId()),
            ]);

            return;
        }

        $isAnonReply = $reply->isAnonymous();

        $userUrl = !$isAnonReply
            ? $this->router->generate(
                name: 'capco_user_profile_show_all',
                parameters: ['slug' => $reply->getAuthor()->getSlug(), '_locale' => $this->defaultLocale],
                referenceType: RouterInterface::ABSOLUTE_URL
            )
            : null;
        $configUrl = $this->router->generate(
            name: 'admin_capco_app_questionnaire_edit',
            parameters: ['id' => $questionnaire->getId(), '_locale' => $this->defaultLocale],
            referenceType: RouterInterface::ABSOLUTE_URL
        );
        $replyUrl = $this->router->generate(
            name: 'app_project_show_questionnaire_reply',
            parameters: [
                'projectSlug' => $questionnaireStep->getProject()->getSlug(),
                'stepSlug' => $questionnaireStep->getSlug(),
                'replyId' => GlobalId::toGlobalId(type: 'Reply', id: $reply->getId()),
            ],
            referenceType: RouterInterface::ABSOLUTE_URL
        );

        if ($questionnaire->isNotifyResponseUpdate()) {
            $messageType = $isAnonReply
                ? QuestionnaireReplyAnonymousUpdateAdminMessage::class
                : QuestionnaireReplyUpdateAdminMessage::class;

            $this->mailer->createAndSendMessage(
                type: $messageType,
                element: $reply,
                params: [
                    'date' => $this->getLongDate(
                        dateTime: $reply->getUpdatedAt(),
                        locale: $this->defaultLocale,
                        timezone: $this->siteParams->getValue(key: 'global.timezone')
                    ),
                    'time' => $this->getTime(dateTime: $reply->getUpdatedAt()),
                    'userURL' => $userUrl,
                    'configURL' => $configUrl,
                ],
                recipient: null,
                recipientEmail: $this->getRecipientEmail(questionnaire: $questionnaire)
            );
        }
        if ($questionnaire->isAcknowledgeReplies() && !$isAnonReply) {
            $params = [
                'date' => $this->getLongDate(
                    dateTime: $reply->getUpdatedAt(),
                    locale: $locale = $reply->getAuthor()->getLocale() ?? $this->defaultLocale,
                    timezone: $this->siteParams->getValue(key: 'global.timezone')
                ),
                'time' => $this->getTime(dateTime: $reply->getUpdatedAt()),
                'endDate' => $reply->getStep()->getEndAt()
                    ? $this->getLongDate(
                        dateTime: $reply->getStep()->getEndAt(),
                        locale: $locale = $reply->getAuthor()->getLocale() ?? $this->defaultLocale,
                        timezone: $this->siteParams->getValue(key: 'global.timezone')
                    )
                    : null,
                'userURL' => $userUrl,
                'configURL' => $configUrl,
                'stepURL' => $replyUrl,
            ];
            $this->mailer->createAndSendMessage(
                type: QuestionnaireAcknowledgeReplyUpdateMessage::class,
                element: $reply,
                params: $params,
                recipient: $reply->getAuthor()
            );
        }
    }

    /**
     * @param array $reply
     *                     The reply is an array because a Reply entity doesn't have soft delete
     *                     The array looks like this :
     *                     [
     *                     'author_slug' => string,
     *                     'questionnaire_id' => string,
     *                     'project_title' => string,
     *                     'deleted_at' => string, which will be transformed into a \DateTimeInterface
     *                     'questionnaire_step_title' => string,
     *                     'author_name' => string,
     *                     ]
     *
     * @throws \Exception
     */
    public function onDelete(array $reply): bool
    {
        $questionnaire = $this->questionnaireRepository->find(id: $reply['questionnaire_id']);
        $isAnonReply = $reply['is_anon_reply'];

        $userUrl = !$isAnonReply
            ? $this->router->generate(
                name: 'capco_user_profile_show_all',
                parameters: ['slug' => $reply['author_slug'], '_locale' => $this->defaultLocale],
                referenceType: RouterInterface::ABSOLUTE_URL
            )
            : null;

        $configUrl = $this->router->generate(
            name: 'admin_capco_app_questionnaire_edit',
            parameters: ['id' => $reply['questionnaire_id'], '_locale' => $this->defaultLocale],
            referenceType: RouterInterface::ABSOLUTE_URL
        );
        $date = \DateTimeImmutable::createFromFormat(format: 'Y-m-d H:i:s', datetime: $reply['deleted_at']);

        $messageType = $isAnonReply
            ? QuestionnaireReplyAnonymousDeleteAdminMessage::class
            : QuestionnaireReplyDeleteAdminMessage::class;

        return $this->mailer->createAndSendMessage(
            type: $messageType,
            element: $reply,
            params: [
                'userURL' => $userUrl,
                'configURL' => $configUrl,
                'date' => $this->getLongDate(
                    dateTime: $date,
                    locale: $this->defaultLocale,
                    timezone: $this->siteParams->getValue(key: 'global.timezone')
                ),
                'time' => $this->getTime(dateTime: $date),
            ],
            recipient: null,
            recipientEmail: $this->getRecipientEmail(questionnaire: $questionnaire)
        );
    }

    private function isValidReply(Reply $reply): bool
    {
        $questionnaire = $reply->getQuestionnaire();
        if (!$questionnaire) {
            $this->logger->error(message: __METHOD__ . ' bad survey', context: [
                'cause' => sprintf('reply %s dont have questionnaire', $reply->getId()),
            ]);

            return false;
        }
        $questionnaireStep = $questionnaire->getStep();
        if (!$questionnaireStep) {
            $this->logger->error(message: __METHOD__ . ' bad survey', context: [
                'cause' => sprintf('survey %s dont have step', $questionnaire->getId()),
            ]);

            return false;
        }
        if (!$reply->getStep()) {
            $this->logger->error(message: __METHOD__ . ' bad reply', context: [
                'cause' => sprintf('reply %s dont have step', $reply->getId()),
            ]);

            return false;
        }

        return true;
    }

    private function confirmAnonymousEmail(Reply $replyAnonymous): void
    {
        $participant = $replyAnonymous->getParticipant();
        if ($participant && !$participant->isEmailConfirmed() && $participant->getConfirmationToken()) {
            $this->mailer->createAndSendMessage(
                type: QuestionnaireReplyAnonymousCreateConfirmMessage::class,
                element: $replyAnonymous,
                params: [
                    'organizationName' => $this->siteParams->getValue(
                        key: 'global.site.organization_name'
                    ),
                    'baseUrl' => $this->router->generate(
                        name: 'app_homepage',
                        parameters: ['token' => $participant->getConfirmationToken()],
                        referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                    ),
                    'subscribeUrl' => $this->router->generate(
                        name: 'capco_app_questionnaire_confirm_anonymous_email',
                        parameters: ['token' => $participant->getConfirmationToken()],
                        referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                    ),
                ],
                recipient: (new User())->setEmail(email: $participant->getEmail())
            );
        }
    }

    private function getRecipientEmail(Questionnaire $questionnaire): ?string
    {
        $owner = $questionnaire->getOwner();

        if ($owner instanceof User && $owner->isAdmin()) {
            return null;
        }

        return $questionnaire->getNotificationsConfiguration()->getEmail();
    }
}
