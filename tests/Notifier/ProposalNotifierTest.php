<?php

namespace Capco\Tests\Notifier;

use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalAdminUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalAknowledgeCreateMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalCreateAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalDeleteAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalModerationPendingAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalModerationPublicationMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalUpdateAdminMessage;
use Capco\AppBundle\Notifier\ProposalNotifier;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Mocks contribution domain objects and the service graph instead of using real objects and
 * stubbing only the notification boundary.
 */
class ProposalNotifierTest extends TestCase
{
    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Verifies the notifier boundary and the pending moderation snapshot without persistence.
     */
    public function testPriorModerationProposalDoesNotSendGenericNotifications(): void
    {
        $proposal = $this->createProposal(requiresPriorModeration: true);
        $proposal->setDeletedAt(deletedAt: new \DateTime(datetime: '2026-11-21 10:00:00'));
        $mailer = $this->createMock(MailerService::class);
        $mailer
            ->expects($this->atMost(1))
            ->method('createAndSendMessage')
            ->willReturnCallback(function (string $messageClass): bool {
                self::assertNotContains(
                    $messageClass,
                    [
                        ProposalCreateAdminMessage::class,
                        ProposalAknowledgeCreateMessage::class,
                        ProposalUpdateAdminMessage::class,
                        ProposalDeleteAdminMessage::class,
                    ]
                );

                return true;
            })
        ;

        $notifier = $this->createNotifier(mailer: $mailer);

        $notifier->onCreate(proposal: $proposal);
        $notifier->onUpdate(proposal: $proposal, updateDateTime: new \DateTimeImmutable(datetime: '2026-11-21 10:00:00'));
        $notifier->onDelete(proposal: $proposal);
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason A proposal whose moderation is deferred until email confirmation must not enqueue
     * generic update or delete notifications that could be processed after the confirmation.
     */
    public function testDeferredPriorModerationProposalDoesNotSendGenericUpdateOrDeleteNotifications(): void
    {
        $proposal = $this->createProposal(requiresPriorModeration: true);
        $proposal->setDeletedAt(deletedAt: new \DateTime(datetime: '2026-11-21 10:00:00'));
        $mailer = $this->createMock(MailerService::class);
        $mailer->expects($this->never())->method('createAndSendMessage');

        $notifier = $this->createNotifier(mailer: $mailer);
        $notifier->onUpdate(proposal: $proposal, updateDateTime: new \DateTimeImmutable(datetime: '2026-11-21 10:00:00'));
        $notifier->onDelete(proposal: $proposal);
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Preserves the existing generic creation notification for proposals outside prior moderation.
     */
    public function testNonModeratedProposalStillSendsGenericCreationNotification(): void
    {
        $proposal = $this->createProposal(requiresPriorModeration: false);
        $mailer = $this->createMock(MailerService::class);
        $mailer
            ->expects($this->once())
            ->method('createAndSendMessage')
            ->with(ProposalCreateAdminMessage::class, $proposal)
        ;

        $this->createNotifier(mailer: $mailer)->onCreate(proposal: $proposal);
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Pending prior moderation notifies the platform inbox once and never acknowledges the author.
     */
    public function testPendingPriorModerationProposalNotifiesPlatformAdministrationOnly(): void
    {
        $proposal = $this->createProposal(requiresPriorModeration: true)->setAuthor(author: new User());
        $siteParameters = $this->createMock(SiteParameterResolver::class);
        $siteParameters
            ->expects($this->exactly(4))
            ->method('getValue')
            ->willReturnCallback(static fn (string $key): string => match ($key) {
                'admin.mail.notifications.receive_address' => 'moderation@example.test',
                'global.site.fullname' => 'Platform name',
                'global.site.url' => 'https://capco.test',
                'global.timezone' => 'Europe/Paris',
                default => throw new \LogicException(message: sprintf('Unexpected site parameter "%s".', $key)),
            })
        ;

        $mailer = $this->createMock(MailerService::class);
        $mailer
            ->expects($this->once())
            ->method('createAndSendMessage')
            ->with(
                ProposalModerationPendingAdminMessage::class,
                $proposal,
                $this->callback(static fn (array $params): bool => 'Europe/Paris' === $params['timezone']),
                null,
                'moderation@example.test'
            )
        ;

        $this->createNotifier(mailer: $mailer, siteParameters: $siteParameters)->onCreate(proposal: $proposal);
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason The queue reloads the proposal when it consumes proposal.create. A delayed
     * message after a moderation refusal must not recreate an already closed moderation task.
     */
    public function testDelayedCreateAfterModerationRefusalDoesNotNotifyAdministration(): void
    {
        $proposal = $this->createProposal(requiresPriorModeration: true)
            ->setTrashedStatus(status: Trashable::STATUS_VISIBLE)
            ->setTrashedReason('Refused by moderation')
        ;
        $mailer = $this->createMock(MailerService::class);
        $mailer->expects($this->never())->method('createAndSendMessage');

        $this->createNotifier(mailer: $mailer)->onCreate(proposal: $proposal);
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason An unconfirmed author has not yet entered the prior-moderation workflow, so no administrator
     * notification may be emitted before confirmation.
     */
    public function testUnconfirmedAuthorDoesNotNotifyAdministrationBeforeEnteringPriorModeration(): void
    {
        $author = (new User())->setConfirmationToken(confirmationToken: 'awaiting-email-confirmation');
        $proposal = $this->createProposal(requiresPriorModeration: true)->setAuthor(author: $author);
        $mailer = $this->createMock(MailerService::class);
        $mailer->expects($this->never())->method('createAndSendMessage');

        $this->createNotifier(mailer: $mailer)->onCreate(proposal: $proposal);
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason An anonymous author must receive their existing email-token authorization in the publication
     * receipt, so the linked proposal page exposes the established deletion action.
     */
    public function testModerationPublicationGivesAnonymousAuthorATokenizedDeletionLink(): void
    {
        $author = (new Participant())->setEmail(email: 'author@example.test');
        $proposal = $this->createProposal(requiresPriorModeration: true)
            ->setParticipant(participant: $author)
            ->setEmailToken(emailToken: 'email-token')
        ;
        $mailer = $this->createMock(MailerService::class);
        $mailer
            ->expects($this->once())
            ->method('createAndSendMessage')
            ->with(
                ProposalModerationPublicationMessage::class,
                $proposal,
                $this->callback(
                    static fn (array $params): bool => 'https://capco.test/proposal?token=email-token' === $params['proposalURL']
                ),
                $author
            )
        ;

        $this->createNotifier(mailer: $mailer)->onModerationPublication(proposal: $proposal);
    }

    public function testOnDeleteDoesNotSendAdminNotificationWhenDisabled(): void
    {
        $configuration = $this->createMock(ProposalFormNotificationConfiguration::class);
        $configuration->method('isOnDelete')->willReturn(false);

        $proposalForm = $this->createMock(ProposalForm::class);
        $proposalForm->method('getNotificationsConfiguration')->willReturn($configuration);

        $proposal = $this->createMock(Proposal::class);
        $proposal->method('getProposalForm')->willReturn($proposalForm);
        $proposal->method('getDeletedAt')->willReturn(new \DateTimeImmutable(datetime: '2026-07-23 10:00:00'));
        $proposal->method('getAnalysts')->willReturn(new ArrayCollection());

        $mailer = $this->createMock(MailerService::class);
        $mailer->expects($this->never())->method('createAndSendMessage');

        $router = $this->createMock(RouterInterface::class);
        $router->method('generate')->willReturn('https://capco.test');

        $localeResolver = $this->createMock(LocaleResolver::class);
        $localeResolver->method('getDefaultLocaleCodeForRequest')->willReturn('fr-FR');

        $notifier = $this->createNotifier(mailer: $mailer, router: $router, localeResolver: $localeResolver);

        $notifier->onDelete(proposal: $proposal);
    }

    private function createProposal(bool $requiresPriorModeration): Proposal
    {
        $configuration = (new ProposalFormNotificationConfiguration())
            ->setOnCreate(onCreate: true)
            ->setOnUpdate(onUpdate: true)
            ->setOnDelete(onDelete: true)
        ;
        $proposalForm = new ProposalForm();
        $proposalForm->setNotificationsConfiguration(configuration: $configuration);

        return (new Proposal())
            ->setProposalForm(proposalForm: $proposalForm)
            ->setRequiresPriorModeration(requiresPriorModeration: $requiresPriorModeration)
        ;
    }

    private function createNotifier(
        MailerService $mailer,
        ?RouterInterface $router = null,
        ?LocaleResolver $localeResolver = null,
        ?SiteParameterResolver $siteParameters = null
    ): ProposalNotifier {
        $router ??= $this->createMock(RouterInterface::class);
        $router->method('generate')->willReturn('https://capco.test');

        $localeResolver ??= $this->createMock(LocaleResolver::class);
        $localeResolver->method('getDefaultLocaleCodeForRequest')->willReturn('fr-FR');
        $siteParameters ??= $this->createMock(SiteParameterResolver::class);

        $proposalAdminUrlResolver = $this->createMock(ProposalAdminUrlResolver::class);
        $proposalAdminUrlResolver->method('getEditUrl')->willReturn('https://capco.test/admin/proposal');
        $proposalUrlResolver = $this->createMock(ProposalUrlResolver::class);
        $proposalUrlResolver->method('__invoke')->willReturn('https://capco.test/proposal');

        return new ProposalNotifier(
            mailer: $mailer,
            siteParams: $siteParameters,
            proposalAdminUrlResolver: $proposalAdminUrlResolver,
            proposalUrlResolver: $proposalUrlResolver,
            urlResolver: $this->createMock(UrlResolver::class),
            router: $router,
            translator: $this->createMock(TranslatorInterface::class),
            userUrlResolver: $this->createMock(UserUrlResolver::class),
            requestStack: $this->createMock(RequestStack::class),
            localeResolver: $localeResolver,
            userRepository: $this->createMock(UserRepository::class)
        );
    }
}
