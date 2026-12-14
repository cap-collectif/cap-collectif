<?php

namespace Capco\Tests\Notifier;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Contribution\ContributionModerationMessage;
use Capco\AppBundle\Notifier\ContributionNotifier;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\RouterInterface;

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
class ContributionNotifierTest extends TestCase
{
    public function testOnModerationDoesNotSendEmailWhenAuthorHasNoEmail(): void
    {
        $author = new Participant();
        $proposal = $this->createMock(Proposal::class);
        $proposal->method('getAuthor')->willReturn($author);

        $mailer = $this->createMock(MailerService::class);
        $mailer
            ->expects($this->never())
            ->method('createAndSendMessage')
        ;

        $urlResolver = $this->createMock(UrlResolver::class);
        $urlResolver
            ->expects($this->never())
            ->method('getObjectUrl')
        ;

        $this->createNotifier(mailer: $mailer, urlResolver: $urlResolver)->onModeration(contribution: $proposal);
    }

    public function testOnModerationSendsEmailWhenAuthorHasEmail(): void
    {
        $author = new Participant();
        $author->setEmail(email: 'participant@example.com');

        $proposal = $this->createMock(Proposal::class);
        $proposal->method('getAuthor')->willReturn($author);

        $urlResolver = $this->createMock(UrlResolver::class);
        $urlResolver
            ->expects($this->once())
            ->method('getObjectUrl')
            ->with($proposal, true)
            ->willReturn('https://capco.dev/proposals/test')
        ;

        $mailer = $this->createMock(MailerService::class);
        $mailer
            ->expects($this->once())
            ->method('createAndSendMessage')
            ->with(
                ContributionModerationMessage::class,
                $proposal,
                [
                    'trashURL' => 'https://capco.dev/proposals/test',
                    'baseURL' => null,
                    'siteName' => null,
                    'siteURL' => null,
                    'platformName' => null,
                ],
                $author
            )
        ;

        $this->createNotifier(mailer: $mailer, urlResolver: $urlResolver)->onModeration(contribution: $proposal);
    }

    public function testOnModerationCanSendEmailWithoutTrashUrl(): void
    {
        $author = new Participant();
        $author->setEmail(email: 'participant@example.com');

        $proposal = $this->createMock(Proposal::class);
        $proposal->method('getAuthor')->willReturn($author);

        $urlResolver = $this->createMock(UrlResolver::class);
        $urlResolver
            ->expects($this->never())
            ->method('getObjectUrl')
        ;

        $mailer = $this->createMock(MailerService::class);
        $mailer
            ->expects($this->once())
            ->method('createAndSendMessage')
            ->with(
                ContributionModerationMessage::class,
                $proposal,
                [
                    'trashURL' => null,
                    'baseURL' => null,
                    'siteName' => null,
                    'siteURL' => null,
                    'platformName' => null,
                ],
                $author
            )
        ;

        $this->createNotifier(mailer: $mailer, urlResolver: $urlResolver)->onModeration(contribution: $proposal, includeTrashUrl: false);
    }

    private function createNotifier(
        MailerService $mailer,
        UrlResolver $urlResolver
    ): ContributionNotifier {
        return new ContributionNotifier(
            mailer: $mailer,
            siteParams: $this->createMock(SiteParameterResolver::class),
            urlResolver: $urlResolver,
            router: $this->createMock(RouterInterface::class),
            localeResolver: $this->createMock(LocaleResolver::class)
        );
    }
}
