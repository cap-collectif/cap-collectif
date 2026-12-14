<?php

namespace Capco\Tests\MessageHandler;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Enum\ProposalPublicationStatus;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Message\ProposalModerationDecisionEmailMessage;
use Capco\AppBundle\MessageHandler\ProposalModerationDecisionEmailMessageHandler;
use Capco\AppBundle\Notifier\ContributionNotifier;
use Capco\AppBundle\Notifier\ProposalNotifier;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\EventListener\SendFailedMessageForRetryListener;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Messenger\Retry\MultiplierRetryStrategy;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Transport\InMemoryTransport;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;
use Symfony\Component\Messenger\Worker;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies the worker retries a transient email failure using the configured Messenger strategy.
 */
class ProposalModerationDecisionEmailMessageHandlerTest extends TestCase
{
    /** @dataProvider decisions */
    public function testWorkerRetriesTransportFailureAndAcknowledgesSuccessfulRetry(string $status): void
    {
        $proposal = (new Proposal())->setParticipant(participant: (new Participant())->setEmail(email: 'author@example.test'));
        $repository = $this->createMock(ProposalRepository::class);
        $repository->method('find')->with('proposal1')->willReturn($proposal);
        $notifier = $this->createMock(ProposalNotifier::class);
        $attempts = 0;
        $failFirstAttempt = static function () use (&$attempts): bool {
            if (1 === ++$attempts) {
                throw new TransportException(message: 'Temporary transport failure');
            }

            return true;
        };
        $mailer = $this->createMock(MailerService::class);
        if (ProposalPublicationStatus::PUBLISHED === $status) {
            $notifier->expects(self::exactly(2))->method('onModerationPublication')->with($proposal)->willReturnCallback(static function () use ($failFirstAttempt): void {
                $failFirstAttempt();
            });
        } else {
            $notifier->expects(self::never())->method('onModerationPublication');
            $mailer->expects(self::exactly(2))->method('createAndSendMessage')->willReturnCallback($failFirstAttempt);
        }
        $contributionNotifier = new ContributionNotifier(
            mailer: $mailer,
            siteParams: $this->createStub(SiteParameterResolver::class),
            urlResolver: $this->createStub(UrlResolver::class),
            router: $this->createStub(RouterInterface::class),
            localeResolver: $this->createStub(LocaleResolver::class),
        );
        $handler = new ProposalModerationDecisionEmailMessageHandler(proposalRepository: $repository, contributionNotifier: $contributionNotifier, proposalNotifier: $notifier);
        $bus = new MessageBus(middlewareHandlers: [new HandleMessageMiddleware(handlersLocator: new HandlersLocator(handlers: [
            ProposalModerationDecisionEmailMessage::class => [$handler],
        ]))]);
        $transport = new InMemoryTransport(serializer: new PhpSerializer());
        $message = new ProposalModerationDecisionEmailMessage(proposalId: 'proposal1', publicationStatus: $status, reason: 'Original reason');
        $transport->send(envelope: new Envelope(message: $message));

        $messenger = Yaml::parseFile(filename: __DIR__ . '/../../config/packages/messenger.yaml')['framework']['messenger'];
        self::assertSame('async', $messenger['routing'][ProposalModerationDecisionEmailMessage::class]);
        $config = $messenger['transports']['async']['retry_strategy'];
        $senders = new Container();
        $senders->set(id: 'async', service: $transport);
        $strategies = new Container();
        $strategies->set(id: 'async', service: new MultiplierRetryStrategy(maxRetries: $config['max_retries'], delayMilliseconds: $config['delay'], multiplier: $config['multiplier'], maxDelayMilliseconds: $config['max_delay']));
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber(subscriber: new SendFailedMessageForRetryListener(sendersLocator: $senders, retryStrategyLocator: $strategies));
        $dispatcher->addListener(eventName: WorkerRunningEvent::class, listener: static fn (WorkerRunningEvent $event) => $event->getWorker()->stop());

        (new Worker(receivers: ['async' => $transport], bus: $bus, eventDispatcher: $dispatcher))->run();
        $sent = $transport->getSent();
        self::assertCount(2, $sent);
        self::assertSame('Original reason', $sent[1]->getMessage()->reason);
        self::assertSame(1, $sent[1]->last(stampFqcn: RedeliveryStamp::class)->getRetryCount());
        self::assertSame($config['delay'], $sent[1]->last(stampFqcn: DelayStamp::class)->getDelay());
        self::assertCount(1, $transport->getRejected());

        (new Worker(receivers: ['async' => $transport], bus: $bus, eventDispatcher: $dispatcher))->run();
        self::assertSame(2, $attempts);
        self::assertCount(1, $transport->getAcknowledged());
    }

    /** @return iterable<string, array{string}> */
    public static function decisions(): iterable
    {
        yield 'publication' => [ProposalPublicationStatus::PUBLISHED];

        yield 'visible refusal' => [ProposalPublicationStatus::TRASHED];

        yield 'hidden refusal' => [ProposalPublicationStatus::TRASHED_NOT_VISIBLE];
    }
}
