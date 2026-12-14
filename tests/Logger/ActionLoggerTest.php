<?php

namespace Capco\Tests\Logger;

use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Message\AppLogMessage;
use Capco\AppBundle\Utils\RequestGuesser;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @internal
 *
 * @coversNothing
 */
class ActionLoggerTest extends TestCase
{
    private MessageBusInterface&MockObject $messageBus;
    private RequestGuesser $requestGuesser;
    private RequestStack $requestStack;
    private Request $request;
    private LoggerInterface&MockObject $logger;

    protected function setUp(): void
    {
        $this->request = new Request(server: ['REMOTE_ADDR' => '127.0.0.1']);

        $requestStack = new RequestStack();
        $requestStack->push(request: $this->request);

        $this->requestStack = $requestStack;

        $this->messageBus = $this->createMock(MessageBusInterface::class);
        $this->requestGuesser = new RequestGuesser(requestStack: $requestStack);
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    /**
     * @phpunit-status non-compliant
     *
     * @phpunit-reason The success cases check only the dispatched message class, and the error provider
     * ignores its user and request inputs.
     */
    public function testLogGraphQLQuery(): void
    {
        $user = new User();
        $user->setId(id: 1);
        $user->setUsername(username: 'test');
        $user->setEmail(email: 'test@test.com');
        $user->addRole(role: UserRole::ROLE_ADMIN);

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with(self::isInstanceOf(AppLogMessage::class))
            ->willReturn(new Envelope(message: new AppLogMessage(
                userId: $user->getId(),
                actionType: 'SHOW',
                description: 'de la liste des utilisateurs',
                entityType: null,
                entityId: null,
                ip: '127.0.0.1'
            )))
        ;

        $this->logger
            ->expects($this->never())
            ->method('log')
            ->with(LogLevel::ERROR, 'You can not access to this action.')
        ;

        $args = new Argument(rawArguments: ['isLogged' => true]);

        $actionLogger = $this->init();
        $actual = $actionLogger->logGraphQLQuery(user: $user, args: $args, actionType: 'SHOW', description: 'de la liste des utilisateurs');

        self::assertTrue($actual);
    }

    /**
     * @dataProvider logGraphQLQueryWithErrorProvider
     *
     * @phpunit-status non-compliant
     *
     * @phpunit-reason The success cases check only the dispatched message class, and the error provider
     * ignores its user and request inputs.
     */
    public function testLogGraphQLQueryWithError(
        ?User $user,
        ?Request $request,
        Argument $args
    ): void {
        $this->messageBus
            ->expects($this->never())
            ->method('dispatch')
        ;

        $this->logger
            ->expects($this->never())
            ->method('log')
            ->with(LogLevel::ERROR, 'You can not access to this action.')
        ;

        $actionLogger = $this->init();
        $actual = $actionLogger->logGraphQLQuery(user: null, args: $args, actionType: 'SHOW', description: 'de la liste des utilisateurs');

        self::assertFalse($actual);
    }

    public function logGraphQLQueryWithErrorProvider(): \Generator
    {
        yield 'with null user' => [
            'user' => null,
            'request' => new Request(server: ['REMOTE_ADDR' => '127.0.0.1']),
            'args' => new Argument(rawArguments: ['isLogged' => true]),
        ];

        yield 'with null request' => [
            'user' => new User(),
            'request' => null,
            'args' => new Argument(rawArguments: ['isLogged' => true]),
        ];

        yield 'with null isLogged argument' => [
            'user' => new User(),
            'request' => new Request(server: ['REMOTE_ADDR' => '127.0.0.1']),
            'args' => new Argument(),
        ];
    }

    /**
     * @phpunit-status non-compliant
     *
     * @phpunit-reason The success cases check only the dispatched message class, and the error provider
     * ignores its user and request inputs.
     */
    public function testLogExport(): void
    {
        $user = new User();
        $user->setId(id: 1);
        $user->setUsername(username: 'test');
        $user->setEmail(email: 'test@test.com');
        $user->addRole(role: UserRole::ROLE_ADMIN);

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with(self::isInstanceOf(AppLogMessage::class))
            ->willReturn(new Envelope(message: new AppLogMessage(
                userId: $user->getId(),
                actionType: 'SHOW',
                description: 'de la liste des utilisateurs',
                entityType: null,
                entityId: null,
                ip: '127.0.0.1'
            )))
        ;

        $this->logger
            ->expects($this->never())
            ->method('log')
            ->with(LogLevel::ERROR, 'You can not access to this action.')
        ;

        $actionLogger = $this->init();
        $actual = $actionLogger->logExport(user: $user, description: 'de la liste des utilisateurs');

        self::assertTrue($actual);
    }

    /**
     * @phpunit-status non-compliant
     *
     * @phpunit-reason The success cases check only the dispatched message class, and the error provider
     * ignores its user and request inputs.
     */
    public function testLogGraphQLMutation(): void
    {
        $user = new User();
        $user->setId(id: 1);
        $user->setUsername(username: 'test');
        $user->setEmail(email: 'test@test.com');
        $user->addRole(role: UserRole::ROLE_ADMIN);

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with(self::isInstanceOf(AppLogMessage::class))
            ->willReturn(new Envelope(message: new AppLogMessage(
                userId: $user->getId(),
                actionType: 'SHOW',
                description: 'de la liste des utilisateurs',
                entityType: null,
                entityId: null,
                ip: '127.0.0.1'
            )))
        ;

        $this->logger
            ->expects($this->never())
            ->method('log')
            ->with(LogLevel::ERROR, 'You can not access to this action.')
        ;

        $actionLogger = $this->init();
        $actual = $actionLogger->logGraphQLMutation(user: $user, actionType: 'CREATE', description: 'de la liste des utilisateurs');

        self::assertTrue($actual);
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks the outbound error-log contract and absence of dispatched messages with real
     * per-test domain data.
     */
    public function testLogError(): void
    {
        $user = new User();
        $user->setId(id: 1);
        $user->setUsername(username: 'test');
        $user->setEmail(email: 'test@test.com');
        $user->addRole(role: UserRole::ROLE_USER);

        $this->messageBus
            ->expects($this->never())
            ->method('dispatch')
        ;

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with('You can not access to this action.')
        ;

        $actionLogger = $this->init();
        $actionLogger->logExport(user: $user, description: 'de la liste des utilisateurs');
    }

    private function init(): ActionLogger
    {
        return new ActionLogger(messageBus: $this->messageBus, requestGuesser: $this->requestGuesser, logger: $this->logger, requestStack: $this->requestStack);
    }
}
