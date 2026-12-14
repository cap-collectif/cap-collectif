<?php

namespace Capco\Tests\Controller\Site;

use Capco\AppBundle\Command\CreateCsvFromEventParticipantsCommand;
use Capco\AppBundle\Command\ExportAnalysisCSVCommand;
use Capco\AppBundle\Command\Service\FilePathResolver\ContributionsFilePathResolver;
use Capco\AppBundle\Command\Service\FilePathResolver\ParticipantsFilePathResolver;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Message\ExportOnDemandMessage;
use Capco\AppBundle\Message\ExportReadyEmailMessage;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\Tests\FeatureFlags\FeatureFlagsAwareTest;
use Capco\Tests\FeatureFlags\FeatureFlagsTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\InMemoryTransport;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @internal
 *
 * @coversNothing
 */
class ExportControllerTest extends WebTestCase implements FeatureFlagsAwareTest
{
    use FeatureFlagsTrait;

    public static function featureFlagOverrides(): array
    {
        return ['export' => true];
    }

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     *
     * @dataProvider eventParticipantDownloads
     *
     * @phpunit-status compliant
     *
     * @phpunit-reason Exercises HTTP and real CSV generation, processing queued exports with an in-memory transport and restoring registration settings and files on failure.
     */
    public function testEventAuthorOrAdminCanDownloadParticipants(
        string $email,
        string $eventId,
        int $participantCount,
        string $expectedParticipantEmail
    ): void {
        $client = self::createClient();
        $client->disableReboot();
        $client->setServerParameter(key: 'HTTP_ACCEPT_LANGUAGE', value: 'fr-FR');
        $transport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.async', service: $transport);
        $em = self::getContainer()->get(id: EntityManagerInterface::class);
        $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);
        $client->loginUser(user: $user);
        $event = $em->getRepository(Event::class)->find($eventId);
        self::assertInstanceOf(Event::class, $event);
        $fileName = CreateCsvFromEventParticipantsCommand::getFilename(eventSlug: $event->getSlug());
        $filePath = self::getContainer()->getParameter(name: 'kernel.project_dir') . '/public/export/' . $fileName;
        $previousContents = is_file(filename: $filePath) ? file_get_contents(filename: $filePath) : null;
        if (null !== $previousContents) {
            self::assertIsString($previousContents);
        }
        $connection = $em->getConnection();
        $previousGuestListEnabled = $event->isGuestListEnabled();

        try {
            // The export subprocess must see the registration setting without changing the shared fixture permanently.
            $connection->update('event', ['guest_list_enabled' => 1], ['id' => $eventId]);
            if (is_file(filename: $filePath)) {
                unlink(filename: $filePath);
            }
            $client->request(method: Request::METHOD_GET, uri: '/export-my-event-participants/' . $eventId);

            self::assertResponseIsSuccessful();
            $response = $client->getResponse();
            if (202 === $response->getStatusCode()) {
                $content = $response->getContent();
                self::assertIsString($content);
                self::assertSame(
                    ['errorTranslationKey' => 'export.requested'],
                    json_decode(json: $content, associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR)
                );
                $envelopes = $transport->getSent();
                self::assertCount(1, $envelopes);
                $message = $envelopes[0]->getMessage();
                self::assertInstanceOf(ExportOnDemandMessage::class, $message);
                self::assertSame('capco:export:events:participants', $message->getCommandName());
                self::assertSame(['eventId' => $eventId], $message->getCommandOptions());
                self::assertSame($filePath, $message->getFilePath());
                self::getContainer()->get(id: MessageBusInterface::class)->dispatch(
                    $envelopes[0]->with(new ReceivedStamp(transportName: 'async'))
                );
                $sent = $transport->getSent();
                self::assertCount(2, $sent);
                self::assertInstanceOf(ExportReadyEmailMessage::class, $sent[1]->getMessage());
            } else {
                self::assertInstanceOf(BinaryFileResponse::class, $response);
                self::assertSame('text/csv; charset=utf-8', $response->headers->get(key: 'Content-Type'));
            }
            self::assertFileExists($filePath);
            $csv = file(filename: $filePath, flags: \FILE_IGNORE_NEW_LINES);
            self::assertIsArray($csv);
            self::assertCount($participantCount + 1, $csv);
            $transform = static fn (string $line): array => str_getcsv(string: $line, separator: ';');

            $rows = [];

            foreach ($csv as $key => $line) {
                $rows[$key] = $transform(line: $line);
            }
            self::assertSame('user_email', ltrim(string: (string) $rows[0][0], characters: "\xEF\xBB\xBF"));
            self::assertContains($expectedParticipantEmail, array_column(array: \array_slice(array: $rows, offset: 1), column_key: 0));
        } finally {
            $connection->update('event', ['guest_list_enabled' => (int) $previousGuestListEnabled], ['id' => $eventId]);
            if (null !== $previousContents) {
                file_put_contents(filename: $filePath, data: $previousContents);
            } elseif (is_file(filename: $filePath)) {
                unlink(filename: $filePath);
            }
        }
    }

    /** @return iterable<string, array{string, string, int, string}> */
    public function eventParticipantDownloads(): iterable
    {
        yield 'admin, including the second page' => ['admin@test.com', 'event1', 51, 'lbrunet@cap-collectif.com'];

        yield 'event author' => ['user@test.com', 'event1', 51, 'lbrunet@cap-collectif.com'];

        yield 'event with anonymous registration' => ['admin@test.com', 'event4', 3, 'jpec@benkyou.com'];
    }

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     *
     * @dataProvider pendingExportRoles
     *
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks real HTTP authorization and the selected files while restoring both files afterward.
     *
     * @param list<string> $restrictedUsers
     */
    public function testPendingModerationExportIsRestrictedByRole(string $stepId, array $restrictedUsers, string $deniedUser): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $em = self::getContainer()->get(id: EntityManagerInterface::class);
        $step = $em->getRepository(CollectStep::class)->find($stepId);
        self::assertNotNull($step);
        $resolver = self::getContainer()->get(id: ContributionsFilePathResolver::class);
        $fullPath = $resolver->getFullExportPath($step);
        $restrictedPath = $resolver->getRestrictedFullExportPath($step);
        $previous = [];
        foreach ([$fullPath, $restrictedPath, $resolver->getSimplifiedExportPath($step), $resolver->getGroupedExportPath($step)] as $path) {
            $previous[$path] = file_exists(filename: $path) ? file_get_contents(filename: $path) : null;
        }
        $url = self::getContainer()->get(id: 'router')->generate('app_project_download', [
            'projectSlug' => $step->getProject()->getSlug(),
            'stepSlug' => $step->getSlug(),
            'fromEmail' => 'true',
        ]);

        try {
            if (!is_dir(filename: \dirname(path: (string) $fullPath))) {
                mkdir(directory: \dirname(path: (string) $fullPath), permissions: 0777, recursive: true);
            }
            file_put_contents(filename: $fullPath, data: 'CONFIDENTIAL_PENDING');
            file_put_contents(filename: $restrictedPath, data: 'RESTRICTED_EXPORT');
            $usersAndPaths = [['userAdmin', $fullPath]];
            foreach ($restrictedUsers as $id) {
                $usersAndPaths[] = [$id, $restrictedPath];
            }
            foreach ($usersAndPaths as [$userId, $expectedPath]) {
                $user = $em->getRepository(User::class)->find($userId);
                self::assertInstanceOf(User::class, $user);
                $client->loginUser(user: $user);
                $client->request(method: Request::METHOD_GET, uri: $url);
                self::assertResponseIsSuccessful();
                $response = $client->getResponse();
                self::assertInstanceOf(BinaryFileResponse::class, $response);
                self::assertSame($expectedPath, $response->getFile()->getPathname());
            }
            $transport = new InMemoryTransport();
            self::getContainer()->set(id: 'test.messenger.transport.async', service: $transport);
            $user = $em->getRepository(User::class)->find($restrictedUsers[0]);
            self::assertInstanceOf(User::class, $user);
            $client->loginUser(user: $user);
            $onDemandUrl = self::getContainer()->get(id: 'router')->generate('app_project_download', [
                'projectSlug' => $step->getProject()->getSlug(),
                'stepSlug' => $step->getSlug(),
            ]);
            $client->request(method: Request::METHOD_GET, uri: $onDemandUrl);
            $response = $client->getResponse();
            if ($response instanceof BinaryFileResponse) {
                self::assertSame($restrictedPath, $response->getFile()->getPathname());
            } else {
                self::assertSame(202, $response->getStatusCode());
                $messages = $transport->getSent();
                self::assertNotEmpty($messages);
                $message = $messages[0]->getMessage();
                self::assertInstanceOf(ExportOnDemandMessage::class, $message);
                self::assertSame($restrictedPath, $message->getFilePath());
            }

            $user = $em->getRepository(User::class)->find($deniedUser);
            self::assertInstanceOf(User::class, $user);
            $client->loginUser(user: $user);
            $client->request(method: Request::METHOD_GET, uri: $url);
            self::assertResponseStatusCodeSame(expectedCode: 403);
        } finally {
            foreach ($previous as $path => $contents) {
                if (null === $contents) {
                    @unlink(filename: (string) $path);
                } else {
                    file_put_contents(filename: (string) $path, data: $contents);
                }
            }
        }
    }

    /** @return iterable<string, array{string, list<string>, string}> */
    public static function pendingExportRoles(): iterable
    {
        yield 'project owner' => ['collectStepProjectWithOwner', ['userTheo'], 'userKiroule'];

        yield 'organisation members' => ['collectstepOrga2', ['valerieMassonDelmotte', 'ChristopheCassou'], 'userTheo'];
    }

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     *
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Creates and deletes shared export files without failure-safe restoration of their
     * initial contents.
     */
    public function testAdminCanDownloadProjectRelatedExports(): void
    {
        $client = $this->createAdminClient();
        $router = self::getContainer()->get(id: 'router');
        $contributionsFilePathResolver = self::getContainer()->get(id: ContributionsFilePathResolver::class);
        $stepRepository = self::getContainer()->get(id: AbstractStepRepository::class);

        foreach ([
            ['croissance-innovation-disruption', 'collecte-des-avis'],
            ['projet-avec-questionnaire', 'questionnaire-des-jo-2024'],
            ['budget-participatif-rennes', 'collecte-des-propositions'],
        ] as [$projectSlug, $stepSlug]) {
            $step = $stepRepository->getOneBySlugAndProjectSlug($stepSlug, $projectSlug);
            self::assertNotNull($step);

            $this->assertDownload(
                client: $client,
                url: $router->generate('app_project_download', [
                    'projectSlug' => $projectSlug,
                    'stepSlug' => $stepSlug,
                    'fromEmail' => 'true',
                ]),
                filePath: $contributionsFilePathResolver->getFullExportPath($step)
            );
        }

        $projectAnalysisFilePath = self::getContainer()->getParameter(name: 'kernel.project_dir') . '/public/export/' . ExportAnalysisCSVCommand::getFilename(projectSlug: 'project-analyse', isOnlyDecision: false);
        $this->assertDownload(
            client: $client,
            url: $router->generate('app_project_analysis_download', ['projectSlug' => 'project-analyse']),
            filePath: $projectAnalysisFilePath
        );

        $projectDecisionFilePath = self::getContainer()->getParameter(name: 'kernel.project_dir') . '/public/export/' . ExportAnalysisCSVCommand::getFilename(projectSlug: 'project-analyse', isOnlyDecision: true);
        $this->assertDownload(
            client: $client,
            url: $router->generate('app_project_decisions_download', ['projectSlug' => 'project-analyse']),
            filePath: $projectDecisionFilePath
        );

        $this->assertExportRequestAccepted(
            client: $client,
            url: $router->generate('app_export_project_contributors', ['projectId' => 'externalProject'])
        );
    }

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     *
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Creates and deletes shared export files without failure-safe restoration of their
     * initial contents.
     */
    public function testAdminCanDownloadStepParticipantExportUsingRawAndGlobalIds(): void
    {
        $client = $this->createAdminClient();
        $stepRepository = self::getContainer()->get(id: AbstractStepRepository::class);
        $step = $stepRepository->find('selectionStepIdfVote');
        self::assertNotNull($step);

        $filePathResolver = self::getContainer()->get(id: ParticipantsFilePathResolver::class);
        $filePath = $filePathResolver->getFullExportPath($step);

        $this->assertDownload(
            client: $client,
            url: '/export-step-contributors/selectionStepIdfVote?fromEmail=true',
            filePath: $filePath
        );
        $this->assertDownload(
            client: $client,
            url: '/export-step-contributors/' . GlobalId::toGlobalId(type: 'SelectionStep', id: 'selectionStepIdfVote') . '?fromEmail=true',
            filePath: $filePath
        );
    }

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     *
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Disables HTTP exception handling and expects an internal access-denied exception
     * instead of asserting the HTTP refusal.
     */
    public function testUserCannotExportAnotherProjectsParticipants(): void
    {
        $client = self::createClient();
        $user = self::getContainer()
            ->get(id: EntityManagerInterface::class)
            ->getRepository(User::class)
            ->findOneBy(['email' => 'user@test.com'])
        ;

        self::assertInstanceOf(User::class, $user);
        $client->loginUser(user: $user);
        $client->catchExceptions(catchExceptions: false);

        self::expectException(AccessDeniedException::class);
        $client->request(method: 'GET', uri: '/export-step-contributors/selectionStepIdfVote?fromEmail=true');
    }

    private function createAdminClient(): KernelBrowser
    {
        $client = self::createClient();
        $user = self::getContainer()
            ->get(id: EntityManagerInterface::class)
            ->getRepository(User::class)
            ->findOneBy(['email' => 'admin@test.com'])
        ;

        self::assertInstanceOf(User::class, $user);
        $client->loginUser(user: $user);
        $client->catchExceptions(catchExceptions: false);

        return $client;
    }

    private function assertDownload(KernelBrowser $client, string $url, string $filePath): void
    {
        $directory = \dirname(path: $filePath);
        if (!is_dir(filename: $directory)) {
            mkdir(directory: $directory, permissions: 0777, recursive: true);
        }
        file_put_contents(filename: $filePath, data: '');

        try {
            $client->request(method: Request::METHOD_GET, uri: $url);
            self::assertSame(200, $client->getResponse()->getStatusCode(), $url);
        } finally {
            unlink(filename: $filePath);
        }
    }

    private function assertExportRequestAccepted(KernelBrowser $client, string $url): void
    {
        $client->disableReboot();
        $logger = self::getContainer()->get(id: 'monolog.logger');
        $handlers = $logger->getHandlers();
        $logger->setHandlers([]);

        try {
            $client->request(method: Request::METHOD_GET, uri: $url);
        } finally {
            $logger->setHandlers($handlers);
        }

        self::assertContains($client->getResponse()->getStatusCode(), [200, 202], $url);
    }
}
