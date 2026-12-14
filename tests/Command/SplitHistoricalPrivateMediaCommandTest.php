<?php

declare(strict_types=1);

namespace Capco\Tests\Command;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Service\MediaAccessResolver;
use Capco\UserBundle\Entity\User;
use Gaufrette\Filesystem;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Authentication\Token\AnonymousToken;

/**
 * @internal
 */
final class SplitHistoricalPrivateMediaCommandTest extends DatabaseCommandTestCase
{
    /** @var list<string> */
    private array $paths = [];

    protected function tearDown(): void
    {
        $filesystem = self::getContainer()->get(id: Filesystem::class);
        foreach ($this->paths as $path) {
            if ($filesystem->has($path)) {
                $filesystem->delete($path);
            }
        }
        parent::tearDown();
    }

    public function testSimulationAndApplyPreservePublicUrlAndMovePrivateResponses(): void
    {
        [$media, $response, $project] = $this->legacy();
        $id = $media->getId();
        $reference = $media->getProviderReference();
        $responseId = $response->getId();
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(0, $tester->execute(input: ['--media-id' => $id]));
        self::assertStringContainsString('private copy required', $tester->getDisplay());
        self::assertSame($id, $this->entityManager->getConnection()->fetchOne(query: 'SELECT media_id FROM responses_medias WHERE response_id = ?', params: [$responseId]));
        $this->paths[] = 'default/0001/01/private-' . Uuid::uuid5(ns: Uuid::NAMESPACE_URL, name: 'capco-private-copy:' . $id)->toString() . '.txt';
        // Resume a verified file left before a previous database transaction committed.
        self::getContainer()->get(id: Filesystem::class)->write(end(array: $this->paths), 'private bytes');
        self::assertSame(0, $tester->execute(input: ['--media-id' => $id, '--apply' => true, '--maintenance-confirmed' => true]));
        $original = $this->entityManager->find(className: Media::class, id: $id);
        $copyId = $original->getMetadataValue(name: 'historical_private_copy');
        self::assertNotNull($copyId);
        $copy = $this->entityManager->find(className: Media::class, id: $copyId);

        self::assertSame($reference, $original->getProviderReference());
        self::assertSame($id, $this->entityManager->find(className: Project::class, id: $project->getId())->getCover()->getId());
        self::assertSame($copyId, $this->entityManager->getConnection()->fetchOne(query: 'SELECT media_id FROM responses_medias WHERE response_id = ?', params: [$responseId]));
        self::getContainer()->get(id: 'security.token_storage')->setToken(new AnonymousToken(secret: 'main', user: 'anonymous'));
        $access = self::getContainer()->get(id: MediaAccessResolver::class);
        self::assertTrue($access->canView($original));
        self::assertFalse($access->canView($copy));
        self::assertTrue($access->canView($copy, $this->entityManager->getRepository(User::class)->find(id: 'user5')));
        self::assertSame('private bytes', self::getContainer()->get(id: Filesystem::class)->read(end(array: $this->paths)));
        self::assertSame(0, $tester->execute(input: ['--media-id' => $id, '--apply' => true, '--maintenance-confirmed' => true]));
        self::assertStringContainsString('Applied: 0 media', $tester->getDisplay());
    }

    public function testApplyRequiresMaintenanceAndMissingFileRemainsPrivate(): void
    {
        [$media] = $this->legacy();
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(2, $tester->execute(input: ['--apply' => true, '--media-id' => $media->getId()]));
        self::getContainer()->get(id: Filesystem::class)->delete($this->paths[0]);
        self::assertSame(1, $tester->execute(input: ['--apply' => true, '--maintenance-confirmed' => true, '--media-id' => $media->getId()]));
        self::assertSame('1', $this->entityManager->find(className: Media::class, id: $media->getId())->getMetadataValue(name: 'private_attachment'));
    }

    /** @dataProvider historicalHtmlPaths */
    public function testHistoricalPrivateHtmlMovesToOneProtectedCopy(string $prefix, bool $marked): void
    {
        [$media, $attachment] = $this->legacy();
        $question = (new SimpleQuestion())->setTitle(title: 'Private editor')->setType(type: 2);
        $response = (new ValueResponse())->setQuestion(question: $question)->setReply(reply: $attachment->getReply())->setValue('Before historical link');
        $this->entityManager->persist($question);
        $this->entityManager->persist($response);
        $this->entityManager->flush();
        $html = '<a href="' . $prefix . 'default/0001/01/' . $media->getProviderReference() . '">File</a>';
        $mapping = $this->entityManager->getClassMetadata(className: $response::class);
        $this->entityManager->getConnection()->update(table: $mapping->getTableName(), data: ['value' => json_encode(value: $html)], criteria: ['id' => $response->getId()]);
        $this->entityManager->refresh($response);
        $this->entityManager->getConnection()->delete(table: 'responses_medias', criteria: ['response_id' => $attachment->getId()]);
        if (!$marked) {
            $this->entityManager->getConnection()->update(table: 'media__media', data: ['provider_metadata' => '{}'], criteria: ['id' => $media->getId()]);
        }
        $this->entityManager->clear();
        $id = $media->getId();
        $copyId = Uuid::uuid5(ns: Uuid::NAMESPACE_URL, name: 'capco-private-copy:' . $id)->toString();
        $this->paths[] = 'default/0001/01/private-' . $copyId . '.txt';
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(0, $tester->execute(input: ['--media-id' => $id, '--format' => 'json']));
        $report = json_decode(json: $tester->getDisplay(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertSame([$id], $report['eligible_media_ids']);
        self::assertSame([], $report['errors']);
        self::assertSame(0, $tester->execute(input: ['--media-id' => $id, '--apply' => true, '--maintenance-confirmed' => true]));
        $copy = $this->entityManager->find(className: Media::class, id: $copyId);
        self::assertInstanceOf(Media::class, $copy);
        $rewritten = $this->entityManager->find(className: ValueResponse::class, id: $response->getId())->getValue();
        self::assertStringContainsString('/media/default/0001/01/' . $copy->getProviderReference(), $rewritten);
        self::assertSame('private bytes', self::getContainer()->get(id: Filesystem::class)->read('default/0001/01/' . $copy->getProviderReference()));
        self::assertStringContainsString(self::getContainer()->getParameter(name: 'router.request_context.host') . '/media/', $rewritten);
        self::assertStringNotContainsString($media->getProviderReference(), $rewritten);
        self::getContainer()->get(id: 'security.token_storage')->setToken(new AnonymousToken(secret: 'main', user: 'anonymous'));
        $access = self::getContainer()->get(id: MediaAccessResolver::class);
        self::assertFalse($access->canView($copy));
        self::assertTrue($access->canView($copy, $this->entityManager->find(className: User::class, id: 'user5')));
        self::assertTrue($access->canView($this->entityManager->find(className: Media::class, id: $id)));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function historicalHtmlPaths(): iterable
    {
        yield 'marked source' => ['/media/', true];

        yield 'unmarked source' => ['/media/', false];

        yield 'marked cached thumbnail' => ['/media/cache/default_avatar/', true];

        yield 'unmarked cached thumbnail' => ['/media/cache/default_avatar/', false];
    }

    public function testConflictingCopyFileCannotPublishOriginalOrBeDeleted(): void
    {
        [$media, $response] = $this->legacy();
        $id = $media->getId();
        $copyId = Uuid::uuid5(ns: Uuid::NAMESPACE_URL, name: 'capco-private-copy:' . $id)->toString();
        $path = 'default/0001/01/private-' . $copyId . '.txt';
        $this->paths[] = $path;
        $filesystem = self::getContainer()->get(id: Filesystem::class);
        $filesystem->write($path, 'Unrelated bytes');
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(1, $tester->execute(input: ['--media-id' => $id, '--apply' => true, '--maintenance-confirmed' => true]));
        self::assertSame('Unrelated bytes', $filesystem->read($path));
        self::assertSame('1', $this->entityManager->find(className: Media::class, id: $id)->getMetadataValue(name: 'private_attachment'));
        self::assertSame($id, $this->entityManager->getConnection()->fetchOne(query: 'SELECT media_id FROM responses_medias WHERE response_id = ?', params: [$response->getId()]));
        self::assertNull($this->entityManager->find(className: Media::class, id: $copyId));
    }

    public function testAmbiguousReferencePreventsConversion(): void
    {
        [$media] = $this->legacy();
        $table = $this->entityManager->getClassMetadata(className: User::class)->getTableName();
        $this->entityManager->getConnection()->update(table: $table, data: ['media_id' => $media->getId()], criteria: ['id' => 'user1']);
        $this->entityManager->clear();
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(1, $tester->execute(input: ['--media-id' => $media->getId(), '--apply' => true, '--maintenance-confirmed' => true]));
        self::assertStringContainsString('ambiguous reference', $tester->getDisplay());
        self::assertSame('1', $this->entityManager->find(className: Media::class, id: $media->getId())->getMetadataValue(name: 'private_attachment'));
    }

    public function testSoftDeletedProposalResponseIsNotAPublicReference(): void
    {
        [$media, $response, $project] = $this->legacy(publicReference: false);
        $connection = $this->entityManager->getConnection();
        $connection->update(table: 'response', data: ['reply_id' => null, 'proposal_id' => 'proposal1'], criteria: ['id' => $response->getId()]);
        $this->entityManager->clear();

        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        $options = ['--media-id' => $media->getId(), '--format' => 'json'];
        self::assertSame(0, $tester->execute(input: $options), $tester->getDisplay());
        $report = json_decode(json: $tester->getDisplay(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertSame([$media->getId()], $report['eligible_media_ids']);

        $connection->update(table: 'proposal', data: ['deleted_at' => '2020-01-01 00:00:00'], criteria: ['id' => 'proposal1']);
        self::assertSame(0, $tester->execute(input: $options), $tester->getDisplay());
        $report = json_decode(json: $tester->getDisplay(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(1, $report['checked_media_count']);
        self::assertSame([], $report['eligible_media_ids']);
        self::assertSame([], $report['errors']);
        self::assertTrue($this->entityManager->getFilters()->isEnabled(name: 'softdeleted'));

        $connection->update(table: 'project', data: ['cover_id' => $media->getId()], criteria: ['id' => $project->getId()]);
        self::assertSame(1, $tester->execute(input: $options));
        $report = json_decode(json: $tester->getDisplay(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertSame([], $report['eligible_media_ids']);
        self::assertCount(1, $report['errors']);
        self::assertStringContainsString('Unsupported confidential or ambiguous reference', $report['errors'][0]['message']);
        self::assertStringContainsString('response ID ' . $response->getId(), $report['errors'][0]['message']);
    }

    public function testPublicOriginalWithoutPrivateReferencesNeedsNoCopy(): void
    {
        [$media, $response] = $this->legacy();
        $this->entityManager->getConnection()->delete(table: 'responses_medias', criteria: ['response_id' => $response->getId()]);
        $this->entityManager->clear();
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(0, $tester->execute(input: ['--media-id' => $media->getId(), '--apply' => true, '--maintenance-confirmed' => true]));
        self::assertStringContainsString('no copy required', $tester->getDisplay());
        $original = $this->entityManager->find(className: Media::class, id: $media->getId());
        self::assertNull($original->getMetadataValue(name: 'private_attachment'));
        self::assertNull($original->getMetadataValue(name: 'historical_private_copy'));
        self::assertSame('1', $original->getMetadataValue(name: 'historical_public_original'));
    }

    public function testSimulationReportsProgressWithoutChangingMedia(): void
    {
        [$first] = $this->legacy();
        [$second] = $this->legacy();
        $connection = $this->entityManager->getConnection();
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(0, $tester->execute(input: []));
        self::assertStringContainsString($second->getId() . ': 1 public reference(s), 1 confidential reference(s)', $tester->getDisplay());
        self::assertStringContainsString('Inventory complete', $tester->getDisplay());
        self::assertStringContainsString('Checking media', $tester->getDisplay());
        self::assertStringContainsString('Eligible media IDs', $tester->getDisplay());
        $summary = substr(string: $tester->getDisplay(), offset: (int) strpos(haystack: $tester->getDisplay(), needle: 'Eligible media IDs'));
        self::assertStringContainsString($second->getId(), $summary);
        self::assertStringNotContainsString($first->getId(), $summary);
        foreach ([$first, $second] as $media) {
            $metadata = json_decode(json: (string) $connection->fetchOne(query: 'SELECT provider_metadata FROM media__media WHERE id = ?', params: [$media->getId()]), associative: true);
            self::assertSame('1', $metadata['private_attachment']);
            self::assertArrayNotHasKey('historical_private_copy', $metadata);
        }
    }

    public function testSimulationIncludesUnicodeEscapedHtmlInJson(): void
    {
        [$media, $attachment] = $this->legacy();
        $question = (new SimpleQuestion())->setTitle(title: 'Private editor')->setType(type: 2);
        $response = (new ValueResponse())->setQuestion(question: $question)->setReply(reply: $attachment->getReply())->setValue('Before historical link');
        $this->entityManager->persist($question);
        $this->entityManager->persist($response);
        $this->entityManager->flush();
        $html = '<a href="/media/default/0001/01/' . $media->getProviderReference() . '">File</a>';
        $mapping = $this->entityManager->getClassMetadata(className: $response::class);
        $encoded = json_encode(value: $html, flags: \JSON_HEX_TAG | \JSON_THROW_ON_ERROR);
        $connection = $this->entityManager->getConnection();
        $connection->update(table: $mapping->getTableName(), data: ['value' => $encoded], criteria: ['id' => $response->getId()]);
        $this->entityManager->clear();
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(0, $tester->execute(input: ['--media-id' => $media->getId(), '--batch-size' => 1]));
        self::assertStringContainsString('2 confidential reference(s)', $tester->getDisplay());
        self::assertSame($encoded, $connection->fetchOne(query: 'SELECT value FROM ' . $mapping->getTableName() . ' WHERE id = ?', params: [$response->getId()]));
        self::assertSame('1', $this->entityManager->find(className: Media::class, id: $media->getId())->getMetadataValue(name: 'private_attachment'));
    }

    public function testJsonAuditReportsEligibleIdsErrorsAndDurationWithoutWriting(): void
    {
        [$media, $response] = $this->legacy();
        $id = $media->getId();
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(0, $tester->execute(input: ['--format' => 'json', '--media-id' => $id]));
        $report = json_decode(json: $tester->getDisplay(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('simulation', $report['mode']);
        self::assertTrue($report['completed']);
        self::assertSame(1, $report['checked_media_count']);
        self::assertSame([$id], $report['eligible_media_ids']);
        self::assertSame([], $report['converted_media_ids']);
        self::assertSame([], $report['errors']);
        self::assertGreaterThanOrEqual(0, $report['duration_seconds']);
        self::assertSame($id, $this->entityManager->getConnection()->fetchOne(query: 'SELECT media_id FROM responses_medias WHERE response_id = ?', params: [$response->getId()]));
        self::assertSame('1', $this->entityManager->find(className: Media::class, id: $id)->getMetadataValue(name: 'private_attachment'));

        self::getContainer()->get(id: Filesystem::class)->delete($this->paths[0]);
        self::assertSame(1, $tester->execute(input: ['--format' => 'json', '--media-id' => $id]));
        $report = json_decode(json: $tester->getDisplay(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertTrue($report['completed']);
        self::assertSame([], $report['eligible_media_ids']);
        self::assertSame([['media_id' => $id, 'message' => 'Source file is missing.']], $report['errors']);
        self::assertGreaterThanOrEqual(0, $report['duration_seconds']);
    }

    public function testJsonAuditReportsInvalidOptionsAsIncomplete(): void
    {
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(2, $tester->execute(input: ['--format' => 'json', '--batch-size' => 0]));
        $report = json_decode(json: $tester->getDisplay(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertFalse($report['completed']);
        self::assertSame(0, $report['checked_media_count']);
        self::assertSame([], $report['eligible_media_ids']);
        self::assertSame([['media_id' => null, 'message' => 'batch-size must be between 1 and 1000.']], $report['errors']);
        self::assertGreaterThanOrEqual(0, $report['duration_seconds']);
    }

    /** @dataProvider historicalHtmlPaths */
    public function testPrivateOnlyHistoricalHtmlIsProtectedWithoutCopying(string $prefix, bool $marked): void
    {
        [$media, $attachment] = $this->legacy(publicReference: false);
        $question = (new SimpleQuestion())->setTitle(title: 'Private editor')->setType(type: 2);
        $response = (new ValueResponse())->setQuestion(question: $question)->setReply(reply: $attachment->getReply())->setValue('Before historical link');
        $this->entityManager->persist($question);
        $this->entityManager->persist($response);
        $this->entityManager->flush();
        $html = '<img src="' . $prefix . 'default/0001/01/' . $media->getProviderReference() . '">';
        $mapping = $this->entityManager->getClassMetadata(className: $response::class);
        $this->entityManager->getConnection()->update(table: $mapping->getTableName(), data: ['value' => json_encode(value: $html)], criteria: ['id' => $response->getId()]);
        $this->entityManager->getConnection()->delete(table: 'responses_medias', criteria: ['response_id' => $attachment->getId()]);
        if (!$marked) {
            $this->entityManager->getConnection()->update(table: 'media__media', data: ['provider_metadata' => '{}'], criteria: ['id' => $media->getId()]);
        }
        $this->entityManager->clear();
        $tester = $this->createCommandTester(commandName: 'capco:media:split-historical-private');
        self::assertSame(0, $tester->execute(input: ['--media-id' => $media->getId(), '--apply' => true, '--maintenance-confirmed' => true, '--format' => 'json']));
        $report = json_decode(json: $tester->getDisplay(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertTrue($report['completed']);
        self::assertSame([], $report['errors']);
        self::assertSame([$media->getId()], $report['eligible_media_ids']);
        self::assertSame([$media->getId()], $report['converted_media_ids']);
        self::getContainer()->get(id: 'security.token_storage')->setToken(new AnonymousToken(secret: 'main', user: 'anonymous'));
        $original = $this->entityManager->find(className: Media::class, id: $media->getId());
        $access = self::getContainer()->get(id: MediaAccessResolver::class);
        self::assertFalse($access->canView($original));
        self::assertTrue($access->canView($original, $this->entityManager->find(className: User::class, id: 'user5')));
        self::assertSame($html, $this->entityManager->find(className: ValueResponse::class, id: $response->getId())->getValue());
        self::assertNull($original->getMetadataValue(name: 'historical_private_copy'));
        self::assertSame('private bytes', self::getContainer()->get(id: Filesystem::class)->read($this->paths[0]));
        self::assertSame(0, $tester->execute(input: ['--media-id' => $media->getId(), '--format' => 'json']));
        self::assertSame([], json_decode(json: $tester->getDisplay(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR)['eligible_media_ids']);
    }

    /** @return array{Media, MediaResponse, Project} */
    private function legacy(bool $publicReference = true): array
    {
        $owner = $this->entityManager->getRepository(User::class)->find(id: 'user5');
        $questionnaire = (new Questionnaire())->setTitle(title: 'Split test')->setOwner(owner: $owner);
        $reply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire)->setAuthor(author: $owner);
        $question = (new MediaQuestion())->setTitle(title: 'Private attachment');
        $media = (new Media())->setName(name: 'split.txt')->setProviderReference(providerReference: bin2hex(string: random_bytes(length: 16)) . '.txt')->setContext(context: 'default')->setContentType(contentType: 'text/plain')->setSize(size: 13);
        $media->setMetadataValue(name: 'private_attachment', value: '1');
        $response = (new MediaResponse())->setQuestion(question: $question)->setReply(reply: $reply)->addMedia($media);
        foreach ([$questionnaire, $reply, $question, $media, $response] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();
        $project = $this->entityManager->getRepository(Project::class)->findOneBy(criteria: ['visibility' => 2]);
        self::assertInstanceOf(Project::class, $project);
        if ($publicReference) {
            // Seed pre-validation historical data, not an authorized new publication.
            $this->entityManager->getConnection()->update(table: 'project', data: ['cover_id' => $media->getId()], criteria: ['id' => $project->getId()]);
            $this->entityManager->refresh($project);
        }
        $this->paths[] = 'default/0001/01/' . $media->getProviderReference();
        self::getContainer()->get(id: Filesystem::class)->write(end(array: $this->paths), 'private bytes');

        return [$media, $response, $project];
    }
}
