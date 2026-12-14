<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Command\CreateCsvFromEventParticipantsCommand;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\EventListener\GraphQlAclListener;
use Capco\AppBundle\GraphQL\ConnectionTraversor;
use Capco\AppBundle\Repository\EventRepository;
use Capco\AppBundle\Toggle\Manager;
use Overblog\GraphQLBundle\Request\Executor;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises targeted CLI exports against real fixtures in a temporary output directory.
 */
class ExportEventParticipantsCommandTest extends DatabaseCommandTestCase
{
    public static function featureFlagOverrides(): array
    {
        return [Manager::export => true, Manager::multilangue => false];
    }

    public function testExportsOnlyTheRequestedEvent(): void
    {
        $command = $this->eventCommand();
        $status = $command->execute(input: ['--eventId' => 'event3', '--delimiter' => ',']);

        self::assertSame(0, $status, $command->getDisplay());
        $directory = $this->temporaryFilePath(filename: 'public/export');
        $files = scandir(directory: $directory);
        \assert(assertion: false !== $files);
        self::assertSame(['participants-grenobleweb2015.csv'], array_values(array: array_diff($files, ['.', '..'])));
        $csv = file_get_contents(filename: $directory . '/participants-grenobleweb2015.csv');
        \assert(assertion: false !== $csv);
        self::assertStringContainsString('user_email,user_firstname,user_lastname,"Prénom d’usage","Nom d’usage",user_privateRegistration', $csv);
        self::assertStringContainsString('xlacot@cap-collectif.com,Xavier,Lacot,,,no', $csv);
    }

    public function testUnknownEventDoesNotExportOtherEvents(): void
    {
        $command = $this->eventCommand();

        self::assertSame(1, $command->execute(input: ['--eventId' => 'missing-event']));
        self::assertStringContainsString('No eligible event found', $command->getDisplay());
        $files = scandir(directory: $this->temporaryFilePath(filename: 'public/export'));
        \assert(assertion: false !== $files);
        self::assertSame([], array_values(array: array_diff($files, ['.', '..'])));
    }

    /**
     * @dataProvider ineligibleEvents
     */
    public function testIneligibleEventDoesNotExportOtherEvents(string $eventId, bool $guestListEnabled): void
    {
        $event = $this->entityManager->find(className: Event::class, id: $eventId);
        self::assertInstanceOf(Event::class, $event);
        $event->setGuestListEnabled(guestListEnabled: $guestListEnabled);
        $this->entityManager->flush();
        $command = $this->eventCommand();

        self::assertSame(1, $command->execute(input: ['--eventId' => $eventId]));
        self::assertStringContainsString('No eligible event found', $command->getDisplay());
        $files = scandir(directory: $this->temporaryFilePath(filename: 'public/export'));
        \assert(assertion: false !== $files);
        self::assertSame([], array_values(array: array_diff($files, ['.', '..'])));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function ineligibleEvents(): iterable
    {
        yield 'awaiting review with registration enabled' => ['eventCreateByAUserReviewAwaiting', true];

        yield 'refused with registration enabled' => ['eventCreateByAUserReviewRefused', true];

        yield 'enabled event with registration disabled' => ['event3', false];
    }

    private function eventCommand(): CommandTester
    {
        (new Filesystem())->mkdir(dirs: $this->temporaryFilePath(filename: 'public/export'));
        $container = self::getContainer();

        $listener = $container->get(id: GraphQlAclListener::class);
        \assert(assertion: $listener instanceof GraphQlAclListener);
        $traversor = $container->get(id: ConnectionTraversor::class);
        \assert(assertion: $traversor instanceof ConnectionTraversor);
        $executor = $container->get(id: Executor::class);
        \assert(assertion: $executor instanceof Executor);
        $repository = $container->get(id: EventRepository::class);
        \assert(assertion: $repository instanceof EventRepository);
        $exportUtils = $container->get(id: ExportUtils::class);
        \assert(assertion: $exportUtils instanceof ExportUtils);
        $manager = $container->get(id: Manager::class);
        \assert(assertion: $manager instanceof Manager);

        return new CommandTester(command: new CreateCsvFromEventParticipantsCommand(
            listener: $listener,
            connectionTraversor: $traversor,
            executor: $executor,
            projectRootDir: $this->temporaryFilePath(filename: ''),
            logger: new NullLogger(),
            eventRepository: $repository,
            exportUtils: $exportUtils,
            manager: $manager
        ));
    }
}
