<?php

namespace Capco\Tests\Controller\Site;

use Application\Migrations\Version20261009120000;
use Application\Migrations\Version20261009180000;
use Capco\AppBundle\DBAL\Enum\EventReviewStatusType;
use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\District\ProjectDistrictPositioner;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventReview;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Page;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\ProposalAnalyst;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\PublicApiToken;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Enum\StatusColor;
use Capco\AppBundle\Enum\VoteType;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Schema\Schema;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises media reuse, delivery and upload over HTTP using synthetic files and transactional data.
 */
final class MediaPrivacyTest extends IdentityWebTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAEElEQVR4nGP4z8AARAwQCgAf7gP9i18U1AAAAABJRU5ErkJggg==';

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        try {
            foreach ($this->files as $file) {
                if (is_file(filename: $file)) {
                    unlink(filename: $file);
                }
            }
        } finally {
            parent::tearDown();
        }
    }

    /** @return array<string, bool> */
    public static function featureFlagOverrides(): array
    {
        return ['private_media_read_enforcement' => true];
    }

    /** @dataProvider profileMutations */
    public function testProfilesRejectPrivateAttachmentsAndAcceptPublicMedia(string $mutation, string $inputType): void
    {
        $owner = $this->account();
        $viewer = $this->account();
        $response = $this->attachment(owner: $owner);
        $media = [...$response->getMedias()][0];
        $this->login(email: $viewer->getEmail());
        $input = ['media' => $media->getId()];
        if ('updateProfilePublicData' === $mutation) {
            $input['username'] = $viewer->getUsername();
        }
        $query = 'mutation($input:' . $inputType . '!){' . $mutation . '(input:$input){user{id media{id url}}}}';
        $result = $this->graphResponse(query: $query, variables: ['input' => $input]);
        self::assertStringNotContainsString($media->getProviderReference(), json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));
        self::assertNull($this->reload(id: $viewer->getId())->getMedia());

        $publicMedia = $this->media();
        $input['media'] = $publicMedia->getId();
        $result = $this->graphql(query: $query, variables: ['input' => $input]);
        self::assertSame($publicMedia->getId(), $result[$mutation]['user']['media']['id']);
        self::assertSame($publicMedia->getId(), $this->reload(id: $viewer->getId())->getMedia()?->getId());
    }

    /** @return iterable<string, array{string, string}> */
    public static function profileMutations(): iterable
    {
        yield 'public profile' => ['updateProfilePublicData', 'UpdateProfilePublicDataInput'];

        yield 'personal profile' => ['updateProfilePersonalData', 'UpdateProfilePersonalDataInput'];
    }

    public function testLegacyAvatarDoesNotExposePrivateMediaMetadata(): void
    {
        $owner = $this->account();
        $viewer = $this->account();
        $media = [...$this->attachment(owner: $owner)->getMedias()][0];
        // Seed a historical association that new writes now reject.
        $this->em->getConnection()->update(table: $this->em->getClassMetadata(className: User::class)->getTableName(), data: ['media_id' => $media->getId()], criteria: ['id' => $viewer->getId()]);
        $this->em->refresh($viewer);

        $result = $this->graphResponse(query: 'query($id:ID!){node(id:$id){...on User{media{id url name providerReference}}}}', variables: ['id' => GlobalId::toGlobalId(type: 'User', id: $viewer->getId())]);
        self::assertSame('Access denied to this field.', $result['extensions']['warnings'][0]['message']);
        self::assertSame(['node', 'media', 'id'], $result['extensions']['warnings'][0]['path']);
        self::assertNull($result['data']['node']['media']);
    }

    /** @dataProvider shieldModes */
    public function testPrivateAttachmentsRequireAuthorizationByDirectUrl(bool $shield): void
    {
        $this->setFeature(feature: 'shield_mode', enabled: $shield);
        $owner = $this->account();
        $media = [...$this->attachment(owner: $owner)->getMedias()][0];
        $relative = 'default/0001/01/' . $media->getProviderReference();
        $this->write(path: 'cache/default_avatar/' . $relative, contents: base64_decode(string: self::PNG));
        $paths = ['/media/' . $relative, '/media/cache/default_avatar/' . $relative, '/media/cache/resolve/default_avatar/' . $relative];
        foreach ($paths as $path) {
            foreach (['GET', 'HEAD'] as $method) {
                $this->browser->request(method: $method, uri: $path);
                self::assertResponseStatusCodeSame(expectedCode: 403);
                self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective(key: 'no-store'));
                self::assertFalse($this->browser->getResponse()->headers->has(key: 'Location'));
            }
        }
        foreach ([false, true, false] as $enforce) {
            $this->setFeatureFlags(overrides: ['private_media_read_enforcement' => $enforce]);
            foreach ($paths as $index => $path) {
                foreach (['GET', 'HEAD'] as $method) {
                    $this->browser->request(method: $method, uri: $path);
                    self::assertResponseStatusCodeSame(expectedCode: $enforce ? 403 : (2 === $index ? 302 : 200));
                    self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective(key: 'no-store'));
                }
            }
        }
        $this->login(email: $owner->getEmail());
        foreach ([true, false] as $enforce) {
            $this->setFeatureFlags(overrides: ['private_media_read_enforcement' => $enforce]);
            foreach ($paths as $index => $path) {
                $this->browser->request(method: 'GET', uri: $path);
                self::assertResponseStatusCodeSame(expectedCode: 2 === $index ? 302 : 200);
                self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective(key: 'no-store'));
            }
        }
        $this->setFeatureFlags(overrides: ['private_media_read_enforcement' => true]);
        $this->logout();
        $this->browser->request(method: 'GET', uri: $paths[1]);
        self::assertResponseStatusCodeSame(expectedCode: 403);
    }

    /** @return iterable<string, array{bool}> */
    public static function shieldModes(): iterable
    {
        yield 'without shield' => [false];

        yield 'with shield' => [true];
    }

    public function testMediaLibraryExcludesVoiceMessagesFromResultsAndCount(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $term = bin2hex(string: random_bytes(length: 8));
        $image = $this->media()->setName(name: "{$term}.png");
        $voice = (new Media())
            ->setName(name: "{$term}.webm")
            ->setContext(context: Media::VOCAL_CONTRIBUTION_CONTEXT)
            ->setContentType(contentType: 'video/webm')
        ;
        $this->em->persist($voice);
        $this->em->flush();
        $this->login(email: $admin->getEmail());

        $result = $this->graphql(
            query: 'query($term: String!) { medias(first: 50, term: $term, showProfilePictures: false) { totalCount edges { node { id width height } } } }',
            variables: ['term' => $term]
        );

        self::assertSame(1, $result['medias']['totalCount']);
        self::assertCount(1, $result['medias']['edges']);
        $node = $result['medias']['edges'][0]['node'];
        self::assertSame($image->getId(), $node['id']);
        self::assertSame(2, $node['width']);
        self::assertSame(2, $node['height']);
    }

    public function testMediaLibraryPaginatesByCreationDateThenById(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $term = bin2hex(string: random_bytes(length: 8));
        $createdAt = new \DateTime(datetime: '2025-01-01 12:00:00');
        $mediaById = [];
        for ($i = 0; $i < 3; ++$i) {
            $media = $this->media()->setName(name: "{$term}-{$i}.png")->setCreatedAt(createdAt: $createdAt);
            $mediaById[$media->getId()] = $media;
        }
        ksort(array: $mediaById);
        [$smallestId, $middleId, $largestId] = array_keys(array: $mediaById);
        $mediaById[$smallestId]->setCreatedAt(createdAt: new \DateTime(datetime: '2025-01-02 12:00:00'));
        $this->em->flush();
        $this->login(email: $admin->getEmail());

        $query = <<<'GRAPHQL'
            query ($term: String!, $after: String) {
              medias(first: 2, after: $after, term: $term, showProfilePictures: false) {
                edges { node { id } }
                pageInfo { endCursor hasNextPage }
              }
            }
            GRAPHQL;
        $first = $this->graphql(query: $query, variables: ['term' => $term])['medias'];
        self::assertCount(2, $first['edges']);
        self::assertTrue($first['pageInfo']['hasNextPage']);

        $second = $this->graphql(
            query: $query,
            variables: ['term' => $term, 'after' => $first['pageInfo']['endCursor']]
        )['medias'];
        self::assertFalse($second['pageInfo']['hasNextPage']);

        $nodes = array_column(array: [...$first['edges'], ...$second['edges']], column_key: 'node');
        self::assertSame([$smallestId, $largestId, $middleId], array_column(array: $nodes, column_key: 'id'));
    }

    public function testMediaLibraryReturnsTheCanvasSizeOfAnAnimatedImage(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $term = bin2hex(string: random_bytes(length: 8));
        $image = $this->media()->setName(name: "{$term}.gif")->setContentType(contentType: 'image/gif');
        // The last frame covers only 2 × 2 pixels of the 7 × 3 canvas.
        $this->write(
            path: "default/0001/01/{$image->getProviderReference()}",
            contents: base64_decode(string: 'R0lGODlhBwADAPAAAP8AAAAAACH5BAAAAAAAIf8LTkVUU0NBUEUyLjADAQAAACwAAAAABwADAAACBISPqQUAIfkEAAAAAAAsAQABAAIAAgCAAAD/AAAAAgKEUQA7')
        );
        $this->em->flush();
        $this->login(email: $admin->getEmail());

        $result = $this->graphql(
            query: 'query($term: String!) { medias(term: $term) { edges { node { width height } } } }',
            variables: ['term' => $term]
        );

        $node = $result['medias']['edges'][0]['node'];
        self::assertSame(7, $node['width']);
        self::assertSame(3, $node['height']);
    }

    public function testMediaLibraryRepairsInvalidDimensionsAndReusesBothWhileTheOriginalIsReadable(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $term = bin2hex(string: random_bytes(length: 8));
        $image = $this->media()->setName(name: "{$term}.png")->setWidth(width: 0)->setHeight(height: 3);
        $this->em->flush();
        $this->login(email: $admin->getEmail());

        $first = $this->graphql(
            query: 'query($term: String!) { medias(term: $term) { edges { node { width } } } }',
            variables: ['term' => $term]
        );
        self::assertSame(2, $first['medias']['edges'][0]['node']['width']);

        // Keep the file readable but make a new image probe fail.
        $this->write(path: "default/0001/01/{$image->getProviderReference()}", contents: '');
        $this->em->clear();
        $second = $this->graphql(
            query: 'query($term: String!) { medias(term: $term) { edges { node { width height } } } }',
            variables: ['term' => $term]
        );
        $node = $second['medias']['edges'][0]['node'];
        self::assertSame(2, $node['width']);
        self::assertSame(2, $node['height']);
    }

    public function testMediaLibraryReturnsNullDimensionsForDocumentsAndUnreadableImages(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $term = bin2hex(string: random_bytes(length: 8));
        // Keep readable PNG bytes to detect an unwanted image probe on a document.
        $this->media()->setName(name: "{$term}.pdf")->setContentType(contentType: 'application/pdf');
        $empty = $this->media()->setName(name: "{$term}-empty.png");
        $this->write(path: "default/0001/01/{$empty->getProviderReference()}", contents: '');
        $corrupt = $this->media()->setName(name: "{$term}.jpg")->setContentType(contentType: 'image/jpeg');
        $this->write(path: "default/0001/01/{$corrupt->getProviderReference()}", contents: "\xFF\xD8\xFF\xE0\x00\x03\x00broken\xFF\xD9");
        // A JPEG truncated before the frame header can yield 0 × 0 without an exception.
        $truncated = $this->media()->setName(name: "{$term}-truncated.jpg")->setContentType(contentType: 'image/jpeg');
        $this->write(
            path: "default/0001/01/{$truncated->getProviderReference()}",
            contents: base64_decode(string: '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAMCAgICAgMCAgIDAwMDBAYEBAQEBAgGBgUGCQgKCgkICQkKDA8MCgsOCwkJDRENDg8QEBEQCgwSExIQEw8QEBD/2wBDAQMDAwQDBAgEBAgQCwkLEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBA=')
        );
        $missing = (new Media())
            ->setName(name: "{$term}.png")
            ->setProviderReference(providerReference: "{$term}.png")
            ->setContentType(contentType: 'image/png')
            ->setWidth(width: 2)
            ->setHeight(height: 2)
        ;
        $this->em->persist($missing);
        $this->em->flush();
        $this->login(email: $admin->getEmail());

        $result = $this->graphql(
            query: 'query($term: String!) { medias(term: $term) { edges { node { width height } } } }',
            variables: ['term' => $term]
        );

        self::assertCount(5, $result['medias']['edges']);
        foreach ($result['medias']['edges'] as $edge) {
            self::assertNull($edge['node']['width']);
            self::assertNull($edge['node']['height']);
        }

        $this->em->clear();
        $stored = $this->em->find(className: Media::class, id: $truncated->getId());
        self::assertNotNull($stored);
        self::assertNull($stored->getWidth());
        self::assertNull($stored->getHeight());
    }

    /** @dataProvider publicReadModes */
    public function testVoiceMessagesRemainProtected(bool $shield, bool $enforce): void
    {
        $this->setFeatureFlags(overrides: ['shield_mode' => $shield, 'private_media_read_enforcement' => $enforce]);
        $media = (new Media())->setName(name: 'private.webm')->setProviderReference(providerReference: bin2hex(string: random_bytes(length: 16)) . '.webm')->setContext(context: Media::VOCAL_CONTRIBUTION_CONTEXT)->setContentType(contentType: 'audio/webm')->setSize(size: 13);
        $this->em->persist($media);
        $this->em->flush();
        $relative = Media::VOCAL_CONTRIBUTION_CONTEXT . '/0001/01/' . $media->getProviderReference();
        $this->write(path: $relative, contents: 'private audio');
        $this->write(path: 'cache/default_avatar/' . $relative, contents: 'private audio');
        foreach ([null, $this->account()] as $viewer) {
            if ($viewer) {
                $this->login(email: $viewer->getEmail());
            }
            foreach (['/media/' . $relative, '/media/cache/default_avatar/' . $relative, '/media/cache/resolve/default_avatar/' . $relative] as $path) {
                foreach (['GET', 'HEAD'] as $method) {
                    $this->browser->request(method: $method, uri: $path);
                    self::assertResponseStatusCodeSame(expectedCode: 403);
                    self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective(key: 'no-store'));
                }
            }
        }
        $this->logout();
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $this->em->flush();
        $this->login(email: $admin->getEmail());
        $this->browser->request(method: 'GET', uri: '/media/' . $relative);
        self::assertResponseStatusCodeSame(expectedCode: 200);
        $response = $this->browser->getResponse();
        self::assertInstanceOf(BinaryFileResponse::class, $response);
        self::assertSame('private audio', file_get_contents(filename: $response->getFile()->getPathname()));
    }

    /** @dataProvider publicReadModes */
    public function testPublicImageAndGeneratedThumbnailRemainReadable(bool $shield, bool $enforce): void
    {
        $this->setFeatureFlags(overrides: ['private_media_read_enforcement' => $enforce]);
        $this->setFeature(feature: 'shield_mode', enabled: $shield);
        $media = $this->media();
        $relative = 'default/0001/01/' . $media->getProviderReference();
        $this->files[] = $this->root() . '/cache/default_avatar/' . $relative;
        $this->browser->request(method: 'GET', uri: '/media/' . $relative);
        self::assertResponseStatusCodeSame(expectedCode: 200);
        $response = $this->browser->getResponse();
        self::assertInstanceOf(BinaryFileResponse::class, $response);
        self::assertSame(base64_decode(string: self::PNG), file_get_contents(filename: $response->getFile()->getPathname()));
        $this->browser->request(method: 'GET', uri: '/media/cache/resolve/default_avatar/' . $relative);
        self::assertResponseStatusCodeSame(expectedCode: 302);
        $this->browser->followRedirect();
        self::assertResponseStatusCodeSame(expectedCode: 200);
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function publicReadModes(): iterable
    {
        foreach ([false, true] as $shield) {
            foreach ([false, true] as $enforce) {
                yield sprintf('shield %d enforcement %d', $shield, $enforce) => [$shield, $enforce];
            }
        }
    }

    public function testRemovingReplyKeepsItsAttachmentsPrivate(): void
    {
        $response = $this->attachment(owner: $this->account());
        $media = [...$response->getMedias()][0];
        $path = '/media/default/0001/01/' . $media->getProviderReference();
        $mediaId = $media->getId();
        $this->em->remove($response->getReply());
        $this->em->flush();
        $this->em->clear();
        $this->browser->request(method: 'GET', uri: $path);
        self::assertResponseStatusCodeSame(expectedCode: 403);
        self::assertSame('1', $this->em->find(className: Media::class, id: $mediaId)->getMetadataValue(name: 'private_attachment'));
    }

    /** @dataProvider analysisAttachments */
    public function testAnalysisAndHiddenAttachmentsRequireAuthorization(string $source, bool $legacy): void
    {
        $owner = $this->account();
        $analyst = $this->account();
        $proposal = (new Proposal())->setTitle(title: 'Analysis attachment')->setProposalForm(proposalForm: $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []))->setAuthor(author: $owner)->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'));
        $assignment = new ProposalAnalyst(proposal: $proposal, analyst: $analyst);
        $proposal->addProposalAnalyst(proposalAnalyst: $assignment);
        $question = (new MediaQuestion())->setTitle(title: 'Internal attachment')->setPrivate(private: false);
        $media = $this->media();
        $public = $this->media();
        $response = (new MediaResponse())->setQuestion(question: $question)->addMedia($media);
        if ('analysis' === $source) {
            $media->setMetadataValue(name: 'private_attachment', value: '1');
            $analysis = (new ProposalAnalysis())->setProposal(proposal: $proposal)->setUpdatedBy(updatedBy: $owner);
            $response->setAnalysis($analysis);
            $this->em->persist($analysis);
        } else {
            $response->setProposal($proposal);
        }
        foreach ([$proposal, $assignment, $question, $response] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        if ('hidden' === $source) {
            $question->setHidden(hidden: true);
            $this->em->flush();
        }
        if ($legacy) {
            $media->setProviderMetadata(providerMetadata: ['filename' => 'existing.png']);
            $this->em->flush();

            require_once __DIR__ . '/../../../src/DoctrineMigrations/Version20261009180000.php';
            $migration = new Version20261009180000(connection: $this->em->getConnection(), logger: new NullLogger());
            $migration->up(schema: new Schema());
            foreach ($migration->getSql() as $query) {
                $this->em->getConnection()->executeStatement(sql: $query->getStatement(), params: $query->getParameters(), types: $query->getTypes());
            }
        }
        $mediaId = $media->getId();
        $responseId = $response->getId();
        $relative = 'default/0001/01/' . $media->getProviderReference();
        $this->write(path: 'cache/default_avatar/' . $relative, contents: base64_decode(string: self::PNG));
        $this->em->clear();
        $media = $this->em->find(className: Media::class, id: $mediaId);
        self::assertSame('1', $media->getMetadataValue(name: 'private_attachment'));
        self::assertNull($this->em->find(className: Media::class, id: $public->getId())->getMetadataValue(name: 'private_attachment'));
        if ($legacy) {
            self::assertSame('existing.png', $media->getMetadataValue(name: 'filename'));
        }
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $this->em->flush();
        foreach ([null, $owner, $this->account(), $analyst, $admin] as $viewer) {
            if ($viewer) {
                $this->login(email: $viewer->getEmail());
            }
            $allowed = $viewer === $analyst || $viewer === $admin;
            foreach (['/media/' . $relative => 200, '/media/cache/default_avatar/' . $relative => 200, '/media/cache/resolve/default_avatar/' . $relative => 302, '/download/' . $responseId . '/media/' . $mediaId => 302] as $path => $status) {
                $this->browser->request(method: 'GET', uri: $path);
                self::assertResponseStatusCodeSame(expectedCode: $allowed ? $status : 403);
                self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective(key: 'no-store'));
            }
            if ($viewer) {
                $this->logout();
            }
        }
        $response = $this->em->find(className: MediaResponse::class, id: $responseId);
        $this->em->remove($response->getAnalysis() ?? $response);
        $this->em->flush();
        $this->em->clear();
        $this->browser->request(method: 'GET', uri: '/media/' . $relative);
        self::assertResponseStatusCodeSame(expectedCode: 403);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function analysisAttachments(): iterable
    {
        yield 'new analysis attachment' => ['analysis', false];

        yield 'legacy analysis attachment' => ['analysis', true];

        yield 'question becomes hidden' => ['hidden', false];

        yield 'legacy hidden attachment' => ['hidden', true];
    }

    public function testRejectedMediaSelectionCannotBeFlushedByAnotherMutation(): void
    {
        $owner = $this->account();
        $viewer = $this->account();
        $questionnaire = (new Questionnaire())->setTitle(title: 'Private files')->setOwner(owner: $owner);
        $step = (new QuestionnaireStep())->setTitle(title: 'Files')->setLabel(label: 'Files');
        $step->setQuestionnaire($questionnaire);
        $this->em->persist($step);
        $question = (new MediaQuestion())->setTitle(title: 'Attachment')->setPrivate(private: false)->setRequired(required: false);
        $association = (new QuestionnaireAbstractQuestion())->setQuestionnaire(questionnaire: $questionnaire)->setQuestion(question: $question)->setPosition(position: 1);
        $questionnaire->addQuestion(question: $association);
        $private = $this->media();
        $own = $this->media();
        $ownerReply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire)->setAuthor(author: $owner)->setDraft(draft: false);
        $ownReply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire)->setAuthor(author: $viewer)->setDraft(draft: false);
        $private->setMetadataValue(name: 'private_attachment', value: '1');
        $own->setMetadataValue(name: 'private_attachment', value: '1');
        $ownerResponse = (new MediaResponse())->setQuestion(question: $question)->addMedia($private);
        $ownResponse = (new MediaResponse())->setQuestion(question: $question)->addMedia($own);
        $ownerReply->addResponse(response: $ownerResponse);
        $ownReply->addResponse(response: $ownResponse);
        foreach ([$questionnaire, $question, $association, $ownerReply, $ownReply, $ownerResponse, $ownResponse] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $responseId = $ownResponse->getId();
        $privatePath = '/download/' . $ownerResponse->getId() . '/media/' . $private->getId();
        $this->login(email: $viewer->getEmail());
        $this->browser->request(method: 'GET', uri: $privatePath);
        self::assertResponseStatusCodeSame(expectedCode: 403);

        $query = 'mutation($reply:UpdateUserReplyInput!,$profile:UpdateProfilePublicDataInput!){first:updateUserReply(input:$reply){reply{id}} second:updateProfilePublicData(input:$profile){user{id}}}';
        $variables = [
            'reply' => [
                'replyId' => GlobalId::toGlobalId(type: 'Reply', id: $ownReply->getId()),
                'draft' => true,
                'responses' => [['question' => GlobalId::toGlobalId(type: 'Question', id: $question->getId()), 'medias' => [$private->getId()]]],
            ],
            'profile' => ['username' => $viewer->getUsername()],
        ];
        $result = $this->graphResponse(query: $query, variables: $variables);
        self::assertSame(['first'], $result['errors'][0]['path']);
        self::assertSame(GlobalId::toGlobalId(type: 'User', id: $viewer->getId()), $result['data']['second']['user']['id']);
        $this->em->clear();
        $stored = $this->em->find(className: MediaResponse::class, id: $responseId);
        $mappedValues = [];

        foreach ([...$stored->getMedias()] as $key => $media2) {
            $mappedValues[$key] = $media2->getId();
        }

        self::assertSame([$own->getId()], $mappedValues);
        $this->browser->request(method: 'GET', uri: $privatePath);
        self::assertResponseStatusCodeSame(expectedCode: 403);

        $file = tempnam(directory: sys_get_temp_dir(), prefix: 'private-attachment-');
        self::assertIsString($file);
        $this->files[] = $file;
        file_put_contents(filename: $file, data: base64_decode(string: self::PNG));
        $this->setFeature(feature: 'antivirus', enabled: false);
        $this->browser->request(method: 'POST', uri: '/api/files', parameters: ['questionId' => GlobalId::toGlobalId(type: 'Question', id: $question->getId())], files: ['file' => new UploadedFile(path: $file, originalName: 'attachment.png', mimeType: 'image/png', error: null, test: true)]);
        self::assertResponseStatusCodeSame(expectedCode: 201);
        $uploaded = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        $newPrivate = $this->em->find(className: Media::class, id: $uploaded['id']);
        $this->files[] = $this->root() . '/default/0001/01/' . $newPrivate->getProviderReference();
        self::assertSame('1', $newPrivate->getMetadataValue(name: 'private_attachment'));
        $variables['reply']['responses'][0]['medias'] = [$own->getId(), $newPrivate->getId()];
        $this->graphql(query: $query, variables: $variables);
        $this->em->clear();
        $stored = $this->em->find(className: MediaResponse::class, id: $responseId);
        $mappedValues2 = [];

        foreach ([...$stored->getMedias()] as $key => $media2) {
            $mappedValues2[$key] = $media2->getId();
        }

        self::assertEqualsCanonicalizing([$own->getId(), $newPrivate->getId()], $mappedValues2);
    }

    /** @dataProvider privateAttachmentRemovalModes */
    public function testPrivatizingAQuestionProtectsItsRemovedAttachments(string $mode): void
    {
        $author = $this->account();
        $author->addRole(role: 'ROLE_ADMIN');
        $form = (new ProposalForm())->setTitle(title: 'Private files')->setOwner(owner: $author);
        $proposal = (new Proposal())->setTitle(title: 'Private transition')->setProposalForm(proposalForm: $form)->setAuthor(author: $author)->setDraft(draft: false);
        $question = (new MediaQuestion())->setTitle(title: 'Attachment')->setPrivate(private: false);
        $association = (new QuestionnaireAbstractQuestion())->setProposalForm(proposalForm: $form)->setQuestion(question: $question)->setPosition(position: 1);
        $form->addQuestion(question: $association);
        $media = $this->media();
        $response = (new MediaResponse())->setQuestion(question: $question)->setProposal(proposal: $proposal)->addMedia($media);
        foreach ([$form, $association, $proposal, $question, $response] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $responseId = $response->getId();
        $questionId = $question->getId();
        $path = '/media/default/0001/01/' . $media->getProviderReference();
        $this->browser->request(method: 'GET', uri: $path);
        self::assertResponseStatusCodeSame(expectedCode: 200);

        $this->em->clear();
        if ('later' === $mode) {
            $this->login(email: $author->getEmail());
            $this->graphql(query: 'mutation($input:UpdateProposalFormInput!){updateProposalForm(input:$input){proposalForm{id}}}', variables: ['input' => [
                'proposalFormId' => $form->getId(),
                'questions' => [['question' => ['id' => GlobalId::toGlobalId(type: 'Question', id: $questionId), 'title' => 'Attachment', 'type' => 'medias', 'private' => true]]],
            ]]);
            $this->logout();
            $this->em->clear();
            self::assertSame('1', $this->em->find(className: Media::class, id: $media->getId())->getMetadataValue(name: 'private_attachment'));
            $this->browser->request(method: 'GET', uri: $path);
            self::assertResponseStatusCodeSame(expectedCode: 403);
        } else {
            $this->em->find(className: MediaQuestion::class, id: $questionId)->setPrivate(private: true);
        }
        $response = $this->em->find(className: MediaResponse::class, id: $responseId);
        if ('clear' === $mode) {
            $response->getMedias()->clear();
        } else {
            $response->setMedias(medias: new ArrayCollection());
        }
        $this->em->flush();
        $this->em->clear();
        self::assertCount(0, $this->em->find(className: MediaResponse::class, id: $responseId)->getMedias());
        $this->browser->request(method: 'GET', uri: $path);
        self::assertResponseStatusCodeSame(expectedCode: 403);
    }

    /** @return iterable<string, array{string}> */
    public static function privateAttachmentRemovalModes(): iterable
    {
        yield 'removed in a later flush' => ['later'];

        yield 'replaced during the privacy change' => ['replace'];

        yield 'cleared during the privacy change' => ['clear'];
    }

    /** @dataProvider enforcementModes */
    public function testUnregisteredFileIsNotServed(bool $enforce): void
    {
        $this->setFeatureFlags(overrides: ['private_media_read_enforcement' => $enforce]);
        $relative = 'default/0001/01/' . bin2hex(string: random_bytes(length: 16)) . '.png';
        $this->write(path: $relative, contents: base64_decode(string: self::PNG));
        $this->browser->request(method: 'GET', uri: '/media/' . $relative);
        self::assertResponseStatusCodeSame(expectedCode: 404);
    }

    public function testMigrationProtectsLegacyAttachmentsAndKeepsOtherMetadata(): void
    {
        $owner = $this->account();
        $media = [...$this->attachment(owner: $owner)->getMedias()][0];
        $emptyMetadataMedia = [...$this->attachment(owner: $owner)->getMedias()][0];
        $public = $this->media();
        $media->setProviderMetadata(['filename' => 'existing.png']);
        $emptyMetadataMedia->setProviderMetadata([]);
        $this->em->flush();

        require_once __DIR__ . '/../../../src/DoctrineMigrations/Version20261009120000.php';
        $migration = new Version20261009120000(connection: $this->em->getConnection(), logger: new NullLogger());
        $migration->up(schema: new Schema());
        foreach ($migration->getSql() as $query) {
            $this->em->getConnection()->executeStatement(sql: $query->getStatement(), params: $query->getParameters(), types: $query->getTypes());
        }
        $this->em->refresh($media);
        $this->em->refresh($emptyMetadataMedia);
        $this->em->refresh($public);
        self::assertSame('1', $media->getMetadataValue('private_attachment'));
        self::assertSame('1', $emptyMetadataMedia->getMetadataValue('private_attachment'));
        self::assertSame('existing.png', $media->getMetadataValue('filename'));
        self::assertNull($public->getMetadataValue(name: 'private_attachment'));
    }

    public function testCropCannotReadAnotherUsersAttachment(): void
    {
        $media = [...$this->attachment(owner: $this->account())->getMedias()][0];
        $this->login(email: $this->account()->getEmail());
        $result = $this->graphResponse(query: 'mutation($input:CropMediaInput!){cropMedia(input:$input){media{id url}}}', variables: ['input' => [
            'mediaId' => $media->getId(), 'filters' => ['size' => ['width' => 1, 'height' => 1], 'start' => ['x' => 0, 'y' => 0]],
        ]]);
        self::assertSame('Access denied to this field.', $result['errors'][0]['message']);
        self::assertFileDoesNotExist($this->root() . '/cache/cropped_media/default/0001/01/' . $media->getProviderReference());
    }

    public function testUploadDoesNotReuseAMatchingConfidentialFile(): void
    {
        $media = [...$this->attachment(owner: $this->account())->getMedias()][0];
        $file = tempnam(directory: sys_get_temp_dir(), prefix: 'media-privacy-');
        self::assertIsString($file);
        $this->files[] = $file;
        file_put_contents(filename: $file, data: base64_decode(string: self::PNG));
        $this->setFeature(feature: 'antivirus', enabled: false);
        $this->browser->request(method: 'POST', uri: '/api/files', parameters: [], files: ['file' => new UploadedFile(path: $file, originalName: $media->getName(), mimeType: 'image/png', error: null, test: true)]);
        self::assertResponseStatusCodeSame(expectedCode: 201);
        $uploaded = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        $newMedia = $this->em->find(className: Media::class, id: $uploaded['id']);
        $this->files[] = $this->root() . '/default/0001/01/' . $newMedia->getProviderReference();
        self::assertNotSame($media->getId(), $newMedia->getId());
        self::assertNotSame($media->getProviderReference(), $newMedia->getProviderReference());
        $this->browser->request(method: 'GET', uri: $uploaded['url']);
        self::assertResponseStatusCodeSame(expectedCode: 200);
    }

    public function testClearingLegacyAvatarDoesNotDeleteItsPrivateAttachment(): void
    {
        $owner = $this->account();
        $viewer = $this->account();
        $media = [...$this->attachment(owner: $owner)->getMedias()][0];
        $id = $media->getId();
        $file = $this->root() . '/default/0001/01/' . $media->getProviderReference();
        // Seed a historical association that new writes now reject.
        $this->em->getConnection()->update(table: $this->em->getClassMetadata(className: User::class)->getTableName(), data: ['media_id' => $media->getId()], criteria: ['id' => $viewer->getId()]);
        $this->em->refresh($viewer);
        $this->login(email: $viewer->getEmail());
        $this->graphql(query: 'mutation($input:UpdateProfilePublicDataInput!){updateProfilePublicData(input:$input){user{id}}}', variables: ['input' => [
            'username' => $viewer->getUsername(), 'media' => null,
        ]]);
        self::assertNull($this->reload(id: $viewer->getId())->getMedia());
        self::assertNotNull($this->em->find(className: Media::class, id: $id));
        self::assertFileExists($file);
    }

    /** @dataProvider enforcementModes */
    public function testProposalIllustrationRejectsAnotherAuthorsAttachment(bool $enforce): void
    {
        $this->setFeatureFlags(overrides: ['private_media_read_enforcement' => $enforce]);
        $media = [...$this->attachment(owner: $this->account())->getMedias()][0];
        $viewer = $this->account();
        $form = $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []);
        $proposal = (new Proposal())->setTitle(title: 'Media access')->setProposalForm(proposalForm: $form)->setAuthor(author: $viewer)->setDraft(draft: false);
        $this->em->persist($proposal);
        $this->em->flush();
        $this->login(email: $viewer->getEmail());
        $query = 'mutation($input:UpdateProposalIllustrationInput!){updateProposalIllustration(input:$input){errorCode proposal{id media{id}}}}';
        $input = ['proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()), 'media' => $media->getId()];
        $result = $this->graphql(query: $query, variables: ['input' => $input]);
        self::assertSame('ACCESS_DENIED', $result['updateProposalIllustration']['errorCode']);
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertNull($proposal->getMedia());

        $publicMedia = $this->media();
        $input['media'] = $publicMedia->getId();
        $result = $this->graphql(query: $query, variables: ['input' => $input]);
        self::assertNull($result['updateProposalIllustration']['errorCode']);
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertSame($publicMedia->getId(), $proposal->getMedia()?->getId());
    }

    /** @return iterable<string, array{bool}> */
    public static function enforcementModes(): iterable
    {
        yield 'enforced' => [true];

        yield 'bypassed' => [false];
    }

    public function testProposalCoverDoesNotGrantAccessToPrivateMedia(): void
    {
        $owner = $this->account();
        $public = $this->media();
        $proposal = (new Proposal())->setTitle(title: 'Public cover')->setProposalForm(proposalForm: $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []))->setAuthor(author: $owner)->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'))->setMedia(media: $public);
        $this->em->persist($proposal);
        $this->em->flush();
        $id = $proposal->getId();
        $query = 'query($id:ID!){node(id:$id){...on Proposal{media{id url}}}}';
        $variables = ['id' => GlobalId::toGlobalId(type: 'Proposal', id: $id)];

        $result = $this->graphql(query: $query, variables: $variables);
        self::assertSame($public->getId(), $result['node']['media']['id']);
        $this->browser->request(method: 'GET', uri: $result['node']['media']['url']);
        self::assertResponseStatusCodeSame(expectedCode: 200);

        $this->login(email: $owner->getEmail());
        $owner = $this->em->find(className: User::class, id: $owner->getId());
        $public = $this->em->find(className: Media::class, id: $public->getId());
        $attachment = $this->attachment(owner: $owner, media: $public);
        $this->logout();
        self::assertSame('1', $public->getMetadataValue(name: 'private_attachment'));
        $this->em->clear();

        $result = $this->graphResponse(query: $query, variables: $variables);
        self::assertSame('Access denied to this field.', $result['extensions']['warnings'][0]['message']);
        self::assertNull($result['data']['node']['media']);
        $this->browser->request(method: 'GET', uri: '/media/default/0001/01/' . $public->getProviderReference());
        self::assertResponseStatusCodeSame(expectedCode: 403);

        $this->browser->request(method: 'GET', uri: '/download/' . $attachment->getId() . '/media/' . $public->getId());
        self::assertResponseStatusCodeSame(expectedCode: 403);
        self::assertSame('1', $this->em->find(className: Media::class, id: $public->getId())->getMetadataValue(name: 'private_attachment'));
    }

    public function testAdminCannotReusePrivateMediaAsProjectCover(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $media = [...$this->attachment(owner: $admin)->getMedias()][0];
        $project = $this->em->getRepository(Project::class)->findOneBy(criteria: ['visibility' => 2]);
        $id = $project->getId();
        $previousCover = $project->getCover()?->getId();
        $this->login(email: $admin->getEmail());
        $result = $this->graphResponse(query: 'mutation($input:UpdateProjectInput!){updateProject(input:$input){project{id}}}', variables: ['input' => [
            'id' => GlobalId::toGlobalId(type: 'Project', id: $id),
            'authors' => [GlobalId::toGlobalId(type: 'User', id: $admin->getId())],
            'cover' => $media->getId(),
        ]]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        self::assertSame('cover', $result['errors'][0]['extensions']['field']);
        $this->em->clear();
        self::assertSame($previousCover, $this->em->find(className: Project::class, id: $id)->getCover()?->getId());
        self::assertSame('1', $this->em->find(className: Media::class, id: $media->getId())->getMetadataValue(name: 'private_attachment'));
    }

    /** @dataProvider projectPublicationScenarios */
    public function testProjectSaveOnlyRechecksProposalMediaWhenPublishing(bool $publishing, bool $addDistrict): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $media = $this->media();
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm4');
        $step = $form->getStep()->setPrivate(private: false)->setIsEnabled(isEnabled: true);
        $project = $step->getProject();
        $initialVisibility = $publishing ? ProjectVisibilityMode::VISIBILITY_ADMIN : ProjectVisibilityMode::VISIBILITY_PUBLIC;
        $project->setVisibility(visibility: $initialVisibility);

        $districtId = 'globalDistrict3';
        $district = $this->em->find(className: GlobalDistrict::class, id: $districtId);
        $positioner = (new ProjectDistrictPositioner())->setProject(project: $project)->setDistrict(district: $district)->setPosition(position: 1);
        $author = (new ProjectAuthor())->setAuthor(author: $admin)->setProject(project: $project);
        $proposal = (new Proposal())->setTitle(title: 'Proposal with a shared image')->setProposalForm(proposalForm: $form)->setAuthor(author: $admin)->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '-1 day'))->setMedia(media: $media);
        $this->em->persist($positioner);
        $this->em->persist($author);
        $this->em->persist($proposal);
        $this->em->flush();
        $this->attachment(owner: $admin, media: $media);

        $projectId = $project->getId();
        $proposalId = $proposal->getId();
        $mediaId = $media->getId();
        $districtIds = $addDistrict ? [$districtId, 'globalDistrict4'] : [$districtId];
        $oldTitle = $project->getTitle();
        $newTitle = 'Updated project settings';
        $transform = static fn (string $id) => GlobalId::toGlobalId(type: 'District', id: $id);

        $districts = [];

        foreach ($districtIds as $key => $id) {
            $districts[$key] = $transform(id: $id);
        }

        $themes = [];

        foreach ([...$project->getThemes()] as $key => $theme) {
            $themes[$key] = $theme->getId();
        }

        $steps = [];

        foreach ($project->getRealSteps() as $key => $step2) {
            $steps[$key] = $step2->getId();
        }

        $input = [
            'projectId' => GlobalId::toGlobalId(type: 'Project', id: $projectId),
            'title' => $newTitle,
            'authors' => [GlobalId::toGlobalId(type: 'User', id: $admin->getId())],
            'districts' => $districts,
            'themes' => $themes,
            'visibility' => 'PUBLIC',
            'publishedAt' => $project->getPublishedAt()->format(format: 'Y-m-d H:i:s'),
            'steps' => $steps,
            'isProposalStepSplitViewEnabled' => $project->getIsProposalStepSplitViewEnabled(),
            'isExternal' => false,
            'opinionCanBeFollowed' => $project->isOpinionCanBeFollowed(),
            'archived' => false,
        ];
        $this->em->clear();
        $this->login(email: $admin->getEmail());
        $result = $this->graphResponse(query: 'mutation($input:UpdateNewProjectInput!){updateNewProject(input:$input){project{title}}}', variables: ['input' => $input]);

        if ($publishing) {
            self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
            self::assertSame('media', $result['errors'][0]['extensions']['field']);
            self::assertSame($media->getProviderReference(), $result['errors'][0]['extensions']['mediaReference']);
        } else {
            self::assertArrayNotHasKey('errors', $result, $result['errors'][0]['message'] ?? '');
            self::assertSame($newTitle, $result['data']['updateNewProject']['project']['title']);
        }

        $this->em->clear();
        $savedProject = $this->em->find(className: Project::class, id: $projectId);
        self::assertSame($initialVisibility, $savedProject->getVisibility());
        self::assertSame($publishing ? $oldTitle : $newTitle, $savedProject->getTitle());
        self::assertSame($districtIds, $savedProject->getProjectDistrictPositionersIds());
        self::assertSame($mediaId, $this->em->find(className: Proposal::class, id: $proposalId)->getMedia()?->getId());
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function projectPublicationScenarios(): iterable
    {
        yield 'resubmit the existing district' => [false, false];

        yield 'add a district to a public project' => [false, true];

        yield 'make a restricted project public' => [true, false];
    }

    public function testRoutineProposalActionsAcceptAnExistingPrivateIllustration(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $proposal = $this->proposalWithHistoricalPrivateIllustration(author: $this->account());
        $step = $proposal->getStep();
        $status = (new Status())->setName(name: 'Reviewed')->setStep(step: $step)->setColor(color: StatusColor::NORMAL);
        $status->setPosition(position: 1);
        $this->em->persist($status);
        $this->em->flush();
        $proposalId = GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId());
        $this->login(email: $admin->getEmail());

        $follow = $this->graphql(query: 'mutation($input:FollowProposalInput!){followProposal(input:$input){proposal{id}}}', variables: ['input' => ['proposalId' => $proposalId, 'notifiedOf' => 'MINIMAL']]);
        self::assertSame($proposalId, $follow['followProposal']['proposal']['id']);

        $report = $this->graphql(query: 'mutation($input:ReportInput!){report(input:$input){report{type}}}', variables: ['input' => ['reportableId' => $proposalId, 'type' => 'SPAM', 'body' => 'Please review this proposal.']]);
        self::assertSame('SPAM', $report['report']['report']['type']);

        $vote = $this->graphql(query: 'mutation($input:AddProposalVoteInput!){addProposalVote(input:$input){vote{id} errorCode}}', variables: ['input' => ['proposalId' => $proposalId, 'stepId' => GlobalId::toGlobalId(type: 'CollectStep', id: $step->getId())]]);
        self::assertNull($vote['addProposalVote']['errorCode']);
        self::assertNotEmpty($vote['addProposalVote']['vote']['id']);

        $updated = $this->graphql(query: 'mutation($input:ApplyProposalStatusInput!){applyProposalStatus(input:$input){error status{id}}}', variables: ['input' => ['proposalIds' => [$proposalId], 'statusId' => $status->getId()]]);
        self::assertNull($updated['applyProposalStatus']['error']);
        self::assertSame($status->getId(), $updated['applyProposalStatus']['status']['id']);

        $question = 'A new question for future proposals';
        $form = $this->graphql(query: 'mutation($input:UpdateProposalFormInput!){updateProposalForm(input:$input){proposalForm{questions{title}}}}', variables: ['input' => [
            'proposalFormId' => $proposal->getProposalForm()->getId(),
            'questions' => [['question' => ['title' => $question, 'type' => 'text', 'private' => false, 'required' => false]]],
        ]]);
        self::assertContains(['title' => $question], $form['updateProposalForm']['proposalForm']['questions']);
    }

    public function testSelectionRejectsAnExistingPrivateIllustrationWhenItMakesAProposalVisible(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $proposal = $this->proposalWithHistoricalPrivateIllustration(author: $admin, privateStep: true);
        $id = $proposal->getId();
        $this->login(email: $admin->getEmail());
        $result = $this->graphResponse(query: 'mutation($input:AddProposalsToStepsInput!){addProposalsToSteps(input:$input){error}}', variables: ['input' => [
            'proposalIds' => [GlobalId::toGlobalId(type: 'Proposal', id: $id)],
            'stepIds' => [GlobalId::toGlobalId(type: 'SelectionStep', id: 'selectionstep1')],
        ]]);

        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        self::assertSame('body', $result['errors'][0]['extensions']['field']);
        $this->em->clear();
        self::assertFalse($this->em->find(className: Proposal::class, id: $id)->isSelected());
    }

    public function testChangingProposalTextChecksOnlyNewMediaReferences(): void
    {
        $author = $this->account();
        $proposal = $this->proposalWithHistoricalPrivateIllustration(author: $author);
        $id = $proposal->getId();
        $image = $proposal->getBody();
        $this->login(email: $author->getEmail());
        $query = 'mutation($input:ChangeProposalContentInput!){changeProposalContent(input:$input){proposal{id}}}';
        $input = ['id' => GlobalId::toGlobalId(type: 'Proposal', id: $id), 'title' => $proposal->getTitle(), 'draft' => false];
        $updatedBody = '<p>Edited text</p>' . $image;
        $this->graphql(query: $query, variables: ['input' => $input + ['body' => $updatedBody]]);
        $this->em->clear();
        $savedBody = $this->em->find(className: Proposal::class, id: $id)->getBody();
        self::assertStringContainsString('Edited text', $savedBody);

        $result = $this->graphResponse(query: $query, variables: ['input' => $input + ['body' => $updatedBody . $image]]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        self::assertSame('body', $result['errors'][0]['extensions']['field']);
        $this->em->clear();
        self::assertSame($savedBody, $this->em->find(className: Proposal::class, id: $id)->getBody());
    }

    public function testChangingArticleThemesAcceptsAnExistingPrivateCover(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $post = $this->em->getRepository(Post::class)->findOneBy(criteria: []);
        $theme = $this->em->find(className: Theme::class, id: 'theme4');
        $post->removeTheme($theme);
        $cover = $this->media();
        $post->setMedia($cover)->setIsPublished(true)->setPublishedAt(new \DateTime(datetime: 'yesterday'));
        $this->em->flush();
        $this->attachment(owner: $admin, media: $cover);
        $id = $post->getId();
        $this->login(email: $admin->getEmail());

        $this->graphql(query: 'mutation($input:UpdatePostInput!){updatePost(input:$input){post{id}}}', variables: ['input' => [
            'id' => GlobalId::toGlobalId(type: 'Post', id: $id),
            'authors' => [GlobalId::toGlobalId(type: 'User', id: $admin->getId())],
            'translations' => [['locale' => 'FR_FR', 'title' => $post->getTitle(), 'body' => $post->getBody()]],
            'publishedAt' => $post->getPublishedAt()->format('Y-m-d H:i:s'),
            'isPublished' => true,
            'displayedOnBlog' => true,
            'commentable' => false,
            'projects' => [],
            'proposals' => [],
            'themes' => [$theme->getId()],
        ]]);

        $this->em->clear();
        $updated = $this->em->find(className: Post::class, id: $id);
        self::assertSame([$theme->getId()], $updated->getThemes()->map(func: static fn (Theme $item) => $item->getId())->getValues());
        self::assertSame($cover->getId(), $updated->getMedia()?->getId());
    }

    public function testPublicProposalAnswerChecksNewAttachmentsInAReplacedCollection(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $proposal = $this->proposalWithHistoricalPrivateIllustration(author: $admin);
        $legacy = $this->media();
        $public = $this->media();
        $forbidden = [...$this->attachment(owner: $admin)->getMedias()][0];
        $form = $proposal->getProposalForm();
        $question = (new MediaQuestion())->setTitle(title: 'Public files');
        $link = (new QuestionnaireAbstractQuestion())->setQuestion(question: $question)->setProposalForm(proposalForm: $form)->setPosition(position: 999);
        $form->addQuestion(question: $link);
        $response = (new MediaResponse())->setQuestion(question: $question)->addMedia($legacy);
        $proposal->addResponse(response: $response);
        foreach ([$question, $link, $response] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $this->attachment(owner: $admin, media: $legacy);
        $this->login(email: $admin->getEmail());

        $query = 'mutation($input:ChangeProposalContentInput!){changeProposalContent(input:$input){proposal{id}}}';
        $input = ['id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()), 'title' => $proposal->getTitle(), 'draft' => false];
        $responseInput = ['question' => GlobalId::toGlobalId(type: 'Question', id: $question->getId()), 'medias' => [$legacy->getId(), $public->getId()]];
        $this->graphql(query: $query, variables: ['input' => $input + ['responses' => [$responseInput]]]);

        $responseInput['medias'][] = $forbidden->getId();
        $result = $this->graphResponse(query: $query, variables: ['input' => $input + ['responses' => [$responseInput]]]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        self::assertSame('medias', $result['errors'][0]['extensions']['field']);
        self::assertSame($forbidden->getProviderReference(), $result['errors'][0]['extensions']['mediaReference']);
        $this->em->clear();
        $saved = $this->em->find(className: MediaResponse::class, id: $response->getId());
        $mappedValues = [];

        foreach ([...$saved->getMedias()] as $key => $media) {
            $mappedValues[$key] = $media->getId();
        }

        self::assertEqualsCanonicalizing([$legacy->getId(), $public->getId()], $mappedValues);
    }

    /** @dataProvider privatePublicHtml */
    public function testPublicProposalRejectsPrivateWysiwygWithoutPersistingIt(string $markup, bool $draft): void
    {
        $owner = $this->account();
        $media = [...$this->attachment(owner: $owner)->getMedias()][0];
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm4');
        $form->setUsingDescription(usingDescription: true);
        $form->getStep()->setEndAt(endAt: new \DateTime(datetime: '+1 year'));
        $form->getStep()->setPrivate(private: false);
        $form->getStep()->getProject()->setVisibility(visibility: 2);
        $body = sprintf($markup, '/media/default/0001/01/' . $media->getProviderReference());
        $proposal = (new Proposal())->setTitle(title: 'Private reuse rejected')->setProposalForm(proposalForm: $form)->setAuthor(author: $owner)->setDraft(draft: $draft)->setBody(body: $draft ? $body : '<p>Original</p>')->setPublishedAt(publishedAt: new \DateTime(datetime: '-1 day'));
        $this->em->persist($proposal);
        $this->em->flush();
        $id = $proposal->getId();
        $previousBody = $proposal->getBody();
        $this->login(email: $owner->getEmail());
        $result = $this->graphResponse(query: 'mutation($input:ChangeProposalContentInput!){changeProposalContent(input:$input){proposal{id}}}', variables: ['input' => [
            'id' => GlobalId::toGlobalId(type: 'Proposal', id: $id), 'title' => $proposal->getTitle(), 'draft' => false, 'body' => $body,
        ]]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        self::assertSame('body', $result['errors'][0]['extensions']['field']);
        $this->em->clear();
        self::assertSame($previousBody, $this->em->find(className: Proposal::class, id: $id)->getBody());
        self::assertSame($draft, $this->em->find(className: Proposal::class, id: $id)->isDraft());
        self::assertSame('1', $this->em->find(className: Media::class, id: $media->getId())->getMetadataValue(name: 'private_attachment'));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function privatePublicHtml(): iterable
    {
        yield 'image' => ['<img src="%s">', false];

        yield 'link' => ['<a href="%s">download</a>', false];

        yield 'greater than in attribute' => ['<img title=">" src="%s">', false];

        yield 'draft publication' => ['<img src="%s">', true];
    }

    public function testPrivateEditorUploadIsProtectedBeforeSubmission(): void
    {
        $owner = $this->account();
        $question = (new SimpleQuestion())->setTitle(title: 'Private editor')->setType(type: 2)->setPrivate(private: true);
        $this->em->persist($question);
        $this->em->flush();
        $this->login(email: $owner->getEmail());
        $file = tempnam(directory: sys_get_temp_dir(), prefix: 'media-privacy-upload-');
        self::assertIsString($file);
        $this->files[] = $file;
        file_put_contents(filename: $file, data: base64_decode(string: self::PNG));
        $this->setFeature(feature: 'antivirus', enabled: false);
        $this->browser->request(method: 'POST', uri: '/api/files', parameters: ['questionId' => GlobalId::toGlobalId(type: 'Question', id: $question->getId())], files: ['file' => new UploadedFile(path: $file, originalName: 'private.png', mimeType: 'image/png', error: null, test: true)]);
        self::assertResponseStatusCodeSame(expectedCode: 201);
        $uploaded = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        $media = $this->em->find(className: Media::class, id: $uploaded['id']);
        $this->files[] = $this->root() . '/default/0001/01/' . $media->getProviderReference();
        self::assertSame('1', $media->getMetadataValue(name: 'private_attachment'));
        $this->browser->request(method: 'GET', uri: $uploaded['url']);
        self::assertResponseStatusCodeSame(expectedCode: 200);
        $this->logout();
        $this->browser->getCookieJar()->clear();
        $this->browser->request(method: 'GET', uri: $uploaded['url']);
        self::assertResponseStatusCodeSame(expectedCode: 403);
    }

    public function testApprovingEventRejectsUnchangedPrivateHtml(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $media = [...$this->attachment(owner: $this->account())->getMedias()][0];
        $event = $this->em->getRepository(Event::class)->findOneBy(criteria: []);
        $review = (new EventReview())->setStatus(status: EventReviewStatusType::AWAITING);
        $event->setReview($review)->setEnabled(false);
        $event->setBody('<img src="/media/default/0001/01/' . $media->getProviderReference() . '">');
        $this->em->persist($review);
        $this->em->flush();
        $id = $event->getId();
        $this->login(email: $admin->getEmail());
        $result = $this->graphResponse(query: 'mutation($input:ReviewEventInput!){reviewEvent(input:$input){event{id}}}', variables: ['input' => ['id' => GlobalId::toGlobalId(type: 'Event', id: $id), 'status' => 'APPROVED']]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        $this->em->clear();
        self::assertFalse($this->em->find(className: Event::class, id: $id)->isEnabledOrApproved());
    }

    public function testScheduledArticleRejectsPrivateHtml(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $media = [...$this->attachment(owner: $this->account())->getMedias()][0];
        $post = $this->em->getRepository(Post::class)->findOneBy(criteria: []);
        $id = $post->getId();
        $previous = $post->getBody();
        $this->login(email: $admin->getEmail());
        $result = $this->graphResponse(query: 'mutation($input:UpdatePostInput!){updatePost(input:$input){post{id}}}', variables: ['input' => [
            'id' => GlobalId::toGlobalId(type: 'Post', id: $id), 'authors' => [GlobalId::toGlobalId(type: 'User', id: $admin->getId())],
            'translations' => [['locale' => 'FR_FR', 'title' => 'Scheduled article', 'body' => '<img src="/media/default/0001/01/' . $media->getProviderReference() . '">']],
            'publishedAt' => (new \DateTime(datetime: '+1 day'))->format(format: 'Y-m-d H:i:s'), 'isPublished' => true, 'displayedOnBlog' => true, 'commentable' => false, 'projects' => [], 'proposals' => [], 'themes' => [],
        ]]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        $this->em->clear();
        self::assertSame($previous, $this->em->find(className: Post::class, id: $id)->getBody());
    }

    /** @dataProvider privatePageHtml */
    public function testPublishingPageRejectsUnchangedPrivateHtml(string $markup): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $media = [...$this->attachment(owner: $this->account())->getMedias()][0];
        $page = $this->em->getRepository(Page::class)->findOneBy(criteria: []);
        $page->setIsEnabled(false);
        $page->setBody(sprintf($markup, '/media/default/0001/01/' . $media->getProviderReference()));
        $this->em->flush();
        $id = $page->getId();
        $this->login(email: $admin->getEmail());
        $result = $this->graphResponse(query: 'mutation($input:UpdatePageInput!){updatePage(input:$input){page{id}}}', variables: ['input' => ['id' => GlobalId::toGlobalId(type: 'Page', id: $id), 'isEnabled' => true, 'translations' => [['locale' => 'FR_FR', 'title' => $page->getTitle(), 'body' => $page->getBody()]]]]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        $this->em->clear();
        self::assertFalse($this->em->find(className: Page::class, id: $id)->getIsEnabled());
    }

    /** @return iterable<string, array{string}> */
    public static function privatePageHtml(): iterable
    {
        yield 'image' => ['<img src="%s">'];

        yield 'srcset' => ['<img srcset="%s 2x">'];
    }

    public function testRejectedSubmissionKeepsPrivateUploadAvailableForRetry(): void
    {
        $owner = $this->account();
        $forbidden = [...$this->attachment(owner: $owner)->getMedias()][0];
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm4');
        $form->setUsingDescription(usingDescription: true);
        $form->getStep()->setEndAt(endAt: new \DateTime(datetime: '+1 year'));
        $form->getStep()->setPrivate(private: false);
        $form->getStep()->getProject()->setVisibility(visibility: 2);
        $question = (new SimpleQuestion())->setTitle(title: 'Private editor')->setType(type: 2)->setPrivate(private: true);
        $link = (new QuestionnaireAbstractQuestion())->setQuestion(question: $question)->setProposalForm(proposalForm: $form)->setPosition(position: 100);
        $form->addQuestion(question: $link);
        $proposal = (new Proposal())->setTitle(title: 'Retry private upload')->setProposalForm(proposalForm: $form)->setAuthor(author: $owner)->setDraft(draft: false)->setBody(body: '<p>Original</p>')->setPublishedAt(publishedAt: new \DateTime(datetime: '-1 day'));
        foreach ([$question, $link, $proposal] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $this->login(email: $owner->getEmail());
        $questionId = GlobalId::toGlobalId(type: 'Question', id: $question->getId());
        $file = tempnam(directory: sys_get_temp_dir(), prefix: 'media-retry-');
        self::assertIsString($file);
        $this->files[] = $file;
        file_put_contents(filename: $file, data: base64_decode(string: self::PNG));
        $this->setFeature(feature: 'antivirus', enabled: false);
        $this->browser->request(method: 'POST', uri: '/api/files', parameters: ['questionId' => $questionId], files: ['file' => new UploadedFile(path: $file, originalName: 'retry.png', mimeType: 'image/png', error: null, test: true)]);
        self::assertResponseStatusCodeSame(expectedCode: 201);
        $uploaded = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        $media = $this->em->find(className: Media::class, id: $uploaded['id']);
        $this->files[] = $this->root() . '/default/0001/01/' . $media->getProviderReference();
        $html = '<img src="/media/default/0001/01/' . $media->getProviderReference() . '">';
        $query = 'mutation($input:ChangeProposalContentInput!){changeProposalContent(input:$input){proposal{id}}}';
        $input = [
            'id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()), 'title' => $proposal->getTitle(), 'draft' => false,
            'body' => '<img src="/media/default/0001/01/' . $forbidden->getProviderReference() . '">',
            'responses' => [['question' => $questionId, 'value' => $html]],
        ];
        $result = $this->graphResponse(query: $query, variables: ['input' => $input]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        self::assertSame('body', $result['errors'][0]['extensions']['field']);
        $this->em->clear();
        self::assertNull($this->em->find(className: Media::class, id: $uploaded['id'])->getMetadataValue(name: 'private_html_responses'));

        $input['body'] = '<p>Corrected public description</p>';
        $result = $this->graphResponse(query: $query, variables: ['input' => $input]);
        self::assertArrayNotHasKey('errors', $result, json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));
        $this->em->clear();
        $saved = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertSame($input['body'], $saved->getBody());
        $responses = $this->em->getRepository(ValueResponse::class)->findBy(criteria: ['proposal' => $saved, 'question' => $question->getId()]);
        self::assertCount(1, $responses);
        self::assertSame($html, $responses[0]->getValue());
    }

    public function testPrivateEditorCannotGrantAccessToAnotherAuthorsMedia(): void
    {
        $media = [...$this->attachment(owner: $this->account())->getMedias()][0];
        $owner = $this->account();
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm4');
        $form->getStep()->setEndAt(endAt: new \DateTime(datetime: '+1 year'));
        $question = (new SimpleQuestion())->setTitle(title: 'Private editor')->setType(type: 2)->setPrivate(private: true);
        $link = (new QuestionnaireAbstractQuestion())->setQuestion(question: $question)->setProposalForm(proposalForm: $form)->setPosition(position: 100);
        $form->addQuestion(question: $link);
        $proposal = (new Proposal())->setTitle(title: 'Private editor grant test')->setProposalForm(proposalForm: $form)->setAuthor(author: $owner)->setDraft(draft: true);
        foreach ([$question, $link, $proposal] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $this->login(email: $owner->getEmail());
        $questionId = GlobalId::toGlobalId(type: 'Question', id: $question->getId());
        $result = $this->graphResponse(query: 'mutation($input:ChangeProposalContentInput!){changeProposalContent(input:$input){proposal{id}}}', variables: ['input' => [
            'id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()), 'title' => $proposal->getTitle(), 'draft' => true,
            'responses' => [['question' => $questionId, 'value' => '<img src="/media/default/0001/01/' . $media->getProviderReference() . '">']],
        ]]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        self::assertSame($questionId, $result['errors'][0]['extensions']['questionId']);
        $this->em->clear();
        self::assertNull($this->em->find(className: Media::class, id: $media->getId())->getMetadataValue(name: 'private_html_responses'));
        $this->browser->request(method: 'GET', uri: '/media/default/0001/01/' . $media->getProviderReference());
        self::assertResponseStatusCodeSame(expectedCode: 403);
    }

    /** @dataProvider publicAttachmentOrigins */
    public function testPublicFileCannotBecomePrivateThroughANewAnswer(bool $converted): void
    {
        $owner = $this->account();
        $media = $this->media();
        if ($converted) {
            $media->setMetadataValue(name: 'historical_public_original', value: '1');
        }
        $project = $this->em->getRepository(Project::class)->findOneBy(criteria: ['visibility' => 2]);
        $project->setCover($media);
        $projectId = $project->getId();
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm4');
        $form->getStep()->setEndAt(endAt: new \DateTime(datetime: '+1 year'));
        $question = (new MediaQuestion())->setTitle(title: 'Private file')->setPrivate(private: true);
        $link = (new QuestionnaireAbstractQuestion())->setQuestion(question: $question)->setProposalForm(proposalForm: $form)->setPosition(position: 100);
        $form->addQuestion(question: $link);
        $proposal = (new Proposal())->setTitle(title: 'Public original reuse')->setProposalForm(proposalForm: $form)->setAuthor(author: $owner)->setDraft(draft: true);
        foreach ([$question, $link, $proposal] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $this->login(email: $owner->getEmail());
        $result = $this->graphResponse(query: 'mutation($input:ChangeProposalContentInput!){changeProposalContent(input:$input){proposal{id}}}', variables: ['input' => [
            'id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()), 'title' => $proposal->getTitle(), 'draft' => true,
            'responses' => [['question' => GlobalId::toGlobalId(type: 'Question', id: $question->getId()), 'medias' => [$media->getId()]]],
        ]]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        $this->em->clear();
        self::assertNull($this->em->find(className: Media::class, id: $media->getId())->getMetadataValue(name: 'private_attachment'));
        self::assertSame($media->getId(), $this->em->find(className: Project::class, id: $projectId)->getCover()->getId());
        self::assertCount(0, $this->em->getRepository(MediaResponse::class)->findBy(criteria: ['proposal' => $proposal->getId()]));
        $this->logout();
        $this->browser->getCookieJar()->clear();
        $this->browser->request(method: 'GET', uri: '/media/default/0001/01/' . $media->getProviderReference());
        self::assertResponseStatusCodeSame(expectedCode: 200);
    }

    /** @return iterable<string, array{bool}> */
    public static function publicAttachmentOrigins(): iterable
    {
        yield 'converted original' => [true];

        yield 'ordinary public cover' => [false];
    }

    /** @dataProvider mediaReadModes */
    public function testMediaGraphqlEnforcementCanBeToggled(string $schema, bool $enforce, string $access): void
    {
        $this->setFeatureFlags(overrides: ['private_media_read_enforcement' => $enforce]);
        $owner = $this->account();
        $reader = 'owner' === $access ? $owner : $this->account();
        $media = $this->media();
        $district = (new GlobalDistrict())->setName(name: 'Historical public cover')->setCover($media);
        $token = bin2hex(string: random_bytes(length: 16));
        $this->em->persist(new PublicApiToken(user: $reader, value: $token));
        $this->em->persist($district);
        $this->em->flush();
        if ('public' !== $access) {
            $this->attachment(owner: $owner, media: $media);
        }
        $query = ['query' => 'query($id:ID!){node(id:$id){...on GlobalDistrict{cover{url}}}}', 'variables' => ['id' => GlobalId::toGlobalId(type: 'District', id: $district->getId())]];
        $this->browser->request(method: 'POST', uri: 'preview' === $schema ? '/graphql' : '/graphql/internal', parameters: [], files: [], server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'preview' === $schema ? 'application/vnd.cap-collectif.preview+json' : 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], content: json_encode(value: $query, flags: \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(expectedCode: 200);
        $result = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertArrayNotHasKey('errors', $result, json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));
        if ('private' === $access && $enforce) {
            self::assertSame('Access denied to this field.', $result['extensions']['warnings'][0]['message']);
        } else {
            self::assertArrayNotHasKey('warnings', $result['extensions'] ?? [], json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));
            self::assertStringContainsString($media->getProviderReference(), $result['data']['node']['cover']['url']);
        }
    }

    /** @return iterable<string, array{string, bool, string}> */
    public static function mediaReadModes(): iterable
    {
        foreach (['internal', 'preview'] as $schema) {
            foreach ([false, true] as $enforce) {
                foreach (['public', 'private', 'owner'] as $access) {
                    yield sprintf('%s enforcement %d %s', $schema, $enforce, $access) => [$schema, $enforce, $access];
                }
            }
        }
    }

    /** @dataProvider editorPrivacyChanges */
    public function testEditorPrivacyTransitionRejectsPublicMedia(string $privacy): void
    {
        $owner = $this->account();
        $owner->addRole(role: 'ROLE_ADMIN');
        $form = (new ProposalForm())->setTitle(title: 'Assessment')->setOwner(owner: $owner);
        $proposal = (new Proposal())->setTitle(title: 'Assessment')->setProposalForm(proposalForm: $form)->setAuthor(author: $owner)->setDraft(draft: false);
        $question = (new SimpleQuestion())->setTitle(title: 'Editor')->setType(type: 2)->setPrivate(private: false);
        $association = (new QuestionnaireAbstractQuestion())->setProposalForm(proposalForm: $form)->setQuestion(question: $question)->setPosition(position: 1);
        $form->addQuestion(question: $association);
        $media = $this->media();
        $path = '/media/default/0001/01/' . $media->getProviderReference();
        $response = (new ValueResponse())->setQuestion(question: $question)->setProposal(proposal: $proposal)->setValue('<img src="' . $path . '">');
        foreach ([$form, $association, $proposal, $question, $response] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $questionId = $question->getId();
        $this->login(email: $owner->getEmail());
        $result = $this->graphResponse(query: 'mutation($input:UpdateProposalFormInput!){updateProposalForm(input:$input){proposalForm{id}}}', variables: ['input' => [
            'proposalFormId' => $form->getId(),
            'questions' => [['question' => ['id' => GlobalId::toGlobalId(type: 'Question', id: $questionId), 'title' => 'Editor', 'type' => 'editor', $privacy => true]]],
        ]]);
        self::assertSame('MEDIA_REUSE_DENIED', $result['errors'][0]['extensions']['code']);
        self::assertSame('value', $result['errors'][0]['extensions']['field']);
        self::assertSame(GlobalId::toGlobalId(type: 'Question', id: $questionId), $result['errors'][0]['extensions']['questionId']);
        $this->logout();
        $this->em->clear();
        self::assertFalse($this->em->find(className: SimpleQuestion::class, id: $questionId)->isPrivate());
        self::assertFalse($this->em->find(className: SimpleQuestion::class, id: $questionId)->getHidden());
        self::assertNull($this->em->find(className: Media::class, id: $media->getId())->getMetadataValue(name: 'private_attachment'));
        $this->browser->request(method: 'GET', uri: $path);
        self::assertResponseStatusCodeSame(expectedCode: 200);
    }

    /** @return iterable<string, array{string}> */
    public static function editorPrivacyChanges(): iterable
    {
        yield 'private' => ['private'];

        yield 'hidden' => ['hidden'];
    }

    /** @dataProvider incompleteHtmlViewers */
    public function testIncompleteReplyHtmlMediaFollowsOwnership(string $viewer, int $status): void
    {
        $owner = $this->account();
        $questionnaire = (new Questionnaire())->setTitle(title: 'Assessment')->setOwner(owner: $owner);
        $reply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire)->setAuthor(author: $owner)->setMissingRequirementsStatus();
        $question = (new SimpleQuestion())->setTitle(title: 'Editor')->setType(type: 2);
        $media = $this->media();
        $media->setMetadataValue(name: 'private_attachment', value: '1');
        $response = (new ValueResponse())->setQuestion(question: $question)->setReply(reply: $reply)->setValue('Before historical link');
        foreach ([$questionnaire, $reply, $question, $response] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $this->em->getConnection()->update(table: $this->em->getClassMetadata(className: ValueResponse::class)->getTableName(), data: ['value' => json_encode(value: '<img src="/media/default/0001/01/' . $media->getProviderReference() . '">')], criteria: ['id' => $response->getId()]);
        $this->em->getConnection()->update(table: 'media__media', data: ['provider_metadata' => json_encode(value: ['private_attachment' => '1', 'private_html_responses' => [$response->getId()]])], criteria: ['id' => $media->getId()]);
        if ('owner' === $viewer) {
            $this->login(email: $owner->getEmail());
        } elseif ('other' === $viewer) {
            $this->login(email: $this->account()->getEmail());
        }
        $path = '/media/default/0001/01/' . $media->getProviderReference();
        $this->em->clear();
        self::assertTrue($this->em->getFilters()->isEnabled(name: 'contributionCompletionStatus'));
        $this->browser->request(method: 'GET', uri: $path);
        self::assertResponseStatusCodeSame(expectedCode: $status);
        self::assertTrue($this->em->getFilters()->isEnabled(name: 'contributionCompletionStatus'));
    }

    /** @return iterable<string, array{string, int}> */
    public static function incompleteHtmlViewers(): iterable
    {
        yield 'owner' => ['owner', 200];

        yield 'anonymous' => ['anonymous', 403];

        yield 'other user' => ['other', 403];
    }

    private function proposalWithHistoricalPrivateIllustration(User $author, bool $privateStep = false): Proposal
    {
        $media = $this->media();
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm4');
        $form->setUsingDescription(usingDescription: true);
        $step = $form->getStep()->setPrivate(private: $privateStep)->setIsEnabled(isEnabled: true)->setEndAt(endAt: new \DateTime(datetime: '+1 year'));
        $step->setVoteType(VoteType::SIMPLE);
        $step->getProject()->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_PUBLIC);
        $proposal = (new Proposal())->setTitle(title: 'Proposal with a shared image')->setProposalForm(proposalForm: $form)->setAuthor(author: $author)->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '-1 day'))->setMedia(media: $media);
        $proposal->setBody(body: '<img src="/media/default/0001/01/' . $media->getProviderReference() . '">');
        $this->em->persist($proposal);
        $this->em->flush();
        $this->attachment(owner: $author, media: $media);

        return $proposal;
    }

    private function attachment(User $owner, ?Media $media = null): MediaResponse
    {
        $questionnaire = (new Questionnaire())->setTitle(title: 'Private files')->setOwner(owner: $owner);
        $reply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire)->setAuthor(author: $owner);
        $question = (new MediaQuestion())->setTitle(title: 'Document')->setPrivate(private: false);
        // Model private upload classification, including deliberately seeded historical sharing.
        $media ??= $this->media();
        $media->setMetadataValue(name: 'private_attachment', value: '1');
        $response = (new MediaResponse())->setQuestion(question: $question)->setReply(reply: $reply)->addMedia($media);
        foreach ([$questionnaire, $reply, $question, $response] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();

        return $response;
    }

    private function media(): Media
    {
        $media = (new Media())->setName(name: 'synthetic-private.png')->setProviderReference(providerReference: bin2hex(string: random_bytes(length: 16)) . '.png')->setContext(context: 'default')->setContentType(contentType: 'image/png')->setSize(size: \strlen(string: base64_decode(string: self::PNG)));
        $this->write(path: 'default/0001/01/' . $media->getProviderReference(), contents: base64_decode(string: self::PNG));
        $this->em->persist($media);
        $this->em->flush();

        return $media;
    }

    private function root(): string
    {
        return self::getContainer()->getParameter(name: 'kernel.project_dir') . '/public/media';
    }

    private function write(string $path, string $contents): void
    {
        $file = $this->root() . '/' . $path;
        if (!is_dir(filename: \dirname(path: $file))) {
            mkdir(directory: \dirname(path: $file), permissions: 0775, recursive: true);
        }
        file_put_contents(filename: $file, data: $contents);
        $this->files[] = $file;
    }
}
