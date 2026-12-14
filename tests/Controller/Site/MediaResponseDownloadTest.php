<?php

namespace Capco\Tests\Controller\Site;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\Tests\IdentityWebTestCase;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\BrowserKit\Cookie;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises attachment authorization over HTTP with transactional fixtures, without reading uploaded files.
 */
final class MediaResponseDownloadTest extends IdentityWebTestCase
{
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

    /** @dataProvider questionnaireViewers */
    public function testQuestionnaireDownloadsFollowReplyPermissions(string $viewer, bool $privateQuestion, bool $allowed): void
    {
        $author = $this->account();
        $manager = $this->account()->addRole(role: 'ROLE_PROJECT_ADMIN');
        $participant = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 16)));
        $questionnaire = (new Questionnaire())->setTitle(title: 'Attachment questionnaire')->setOwner(owner: $manager);
        $reply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire)->setAuthor(author: $author)->setParticipant(participant: $participant)->setDraft(draft: true);
        $response = $this->attachment(private: $privateQuestion);
        $response->setReply(reply: $reply);
        foreach ([$participant, $questionnaire, $reply] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();

        if (\in_array(needle: $viewer, haystack: ['author', 'author with invalid cookie', 'manager', 'administrator', 'other user', 'other user with participant cookie'], strict: true)) {
            $user = match ($viewer) {
                'author', 'author with invalid cookie' => $author,
                'manager' => $manager,
                default => $this->account(),
            };
            if ('administrator' === $viewer) {
                $user->addRole(role: 'ROLE_ADMIN');
                $this->em->flush();
            }
            $this->login(email: $user->getEmail());
        }
        if (\in_array(needle: $viewer, haystack: ['participant', 'other user with participant cookie'], strict: true)) {
            $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: base64_encode(string: $participant->getToken())));
        }
        if (\in_array(needle: $viewer, haystack: ['reply cookie', 'invalid participant with reply cookie', 'other participant with reply cookie', 'different reply cookie'], strict: true)) {
            $cookieReply = $reply;
            if ('different reply cookie' === $viewer) {
                $cookieReply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire)->setParticipant(participant: $participant);
                $this->em->persist($cookieReply);
                $this->em->flush();
            }
            $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoAnonReply', value: base64_encode(string: json_encode(value: [
                GlobalId::toGlobalId(type: 'Questionnaire', id: $questionnaire->getId()) => [[
                    'replyId' => GlobalId::toGlobalId(type: 'Reply', id: $cookieReply->getId()), 'token' => $participant->getToken(),
                ]],
            ], flags: \JSON_THROW_ON_ERROR))));
        }
        if (\in_array(needle: $viewer, haystack: ['author with invalid cookie', 'invalid participant with reply cookie'], strict: true)) {
            $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: 'invalid'));
        }
        if ('other participant with reply cookie' === $viewer) {
            $otherParticipant = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 16)));
            $this->em->persist($otherParticipant);
            $this->em->flush();
            $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: base64_encode(string: $otherParticipant->getToken())));
        }

        $this->download(response: $response, media: [...$response->getMedias()][0], allowed: $allowed);
    }

    /** @return iterable<string, array{string, bool, bool}> */
    public static function questionnaireViewers(): iterable
    {
        yield 'anonymous on legacy public question' => ['anonymous', false, false];

        yield 'anonymous on private question' => ['anonymous', true, false];

        yield 'unrelated signed-in user' => ['other user', false, false];

        yield 'author of a draft' => ['author', true, true];

        yield 'questionnaire manager' => ['manager', true, true];

        yield 'administrator' => ['administrator', true, true];

        yield 'participant owns reply' => ['participant', false, true];

        yield 'exact reply cookie' => ['reply cookie', true, true];

        yield 'cookie for another reply' => ['different reply cookie', false, false];

        yield 'invalid participant cannot fall back' => ['invalid participant with reply cookie', false, false];

        yield 'other participant overrides reply cookie' => ['other participant with reply cookie', false, false];

        yield 'signed-in outsider ignores participant cookie' => ['other user with participant cookie', false, false];

        yield 'signed-in author ignores invalid participant cookie' => ['author with invalid cookie', true, true];
    }

    public function testPublicResponseCannotDownloadAnotherResponsesAttachment(): void
    {
        $publicResponse = $this->attachment(private: false);
        $publicResponse->setUser(user: $this->account());
        $privateResponse = $this->attachment(private: true);
        $questionnaire = (new Questionnaire())->setTitle(title: 'Private attachment questionnaire');
        $reply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire);
        $privateResponse->setReply(reply: $reply);
        $this->em->persist($questionnaire);
        $this->em->persist($reply);
        $this->em->flush();

        $this->download(response: $publicResponse, media: [...$publicResponse->getMedias()][0], allowed: true);
        $this->browser->request(method: 'GET', uri: $this->url(response: $publicResponse, media: [...$privateResponse->getMedias()][0]));

        self::assertResponseStatusCodeSame(expectedCode: 404);
        self::assertFalse($this->browser->getResponse()->headers->has(key: 'Location'));
        self::assertFalse($this->browser->getResponse()->headers->has(key: 'Content-Disposition'));
    }

    /** @dataProvider proposalViewers */
    public function testProposalAttachmentPermissionsArePreserved(string $viewer, bool $privateQuestion, bool $allowed): void
    {
        $author = $this->account();
        $form = $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []);
        $proposal = (new Proposal())->setTitle(title: 'Attachment proposal')->setProposalForm(proposalForm: $form)->setAuthor(author: $author)->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'));
        $response = $this->attachment(private: $privateQuestion);
        $response->setProposal(proposal: $proposal);
        $this->em->persist($proposal);
        $this->em->flush();
        if ('author' === $viewer) {
            $this->login(email: $author->getEmail());
        }

        $this->download(response: $response, media: [...$response->getMedias()][0], allowed: $allowed);
    }

    /** @return iterable<string, array{string, bool, bool}> */
    public static function proposalViewers(): iterable
    {
        yield 'public proposal attachment' => ['anonymous', false, true];

        yield 'private proposal attachment denied' => ['anonymous', true, false];

        yield 'private proposal attachment author' => ['author', true, true];
    }

    public function testBypassDoesNotAuthorizeResponseDownloads(): void
    {
        $this->setFeatureFlags(overrides: ['private_media_read_enforcement' => false]);
        $response = $this->attachment(private: true);
        $response->setUser(user: $this->account());
        $this->em->flush();
        $media = [...$response->getMedias()][0];
        $this->browser->request(method: 'GET', uri: $this->url(response: $response, media: $media));
        self::assertResponseStatusCodeSame(expectedCode: 403);
        $this->browser->request(method: 'GET', uri: '/media/default/0001/01/' . $media->getProviderReference());
        self::assertResponseStatusCodeSame(expectedCode: 200);
        self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective(key: 'no-store'));
    }

    private function attachment(bool $private): MediaResponse
    {
        $question = (new MediaQuestion())->setTitle(title: 'Attachment')->setPrivate(private: $private);
        $media = (new Media())->setName(name: 'attachment.pdf')->setProviderReference(providerReference: bin2hex(string: random_bytes(length: 16)) . '.pdf')->setContext(context: 'default')->setContentType(contentType: 'application/pdf');
        $file = self::getContainer()->getParameter(name: 'kernel.project_dir') . '/public/media/default/0001/01/' . $media->getProviderReference();
        file_put_contents(filename: $file, data: '%PDF-synthetic attachment');
        $this->files[] = $file;
        $response = (new MediaResponse())->setQuestion(question: $question)->addMedia($media);
        foreach ([$question, $media, $response] as $entity) {
            $this->em->persist($entity);
        }

        return $response;
    }

    private function url(MediaResponse $response, Media $media): string
    {
        return '/download/' . $response->getId() . '/media/' . $media->getId();
    }

    private function download(MediaResponse $response, Media $media, bool $allowed): void
    {
        $this->browser->request(method: 'GET', uri: $this->url(response: $response, media: $media));

        self::assertResponseStatusCodeSame(expectedCode: $allowed ? 302 : 403);
        if ($allowed) {
            self::assertStringContainsString('/media/default/0001/01/' . $media->getProviderReference(), $this->browser->getResponse()->headers->get(key: 'Location'));
            self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective(key: 'no-store'));
        } else {
            self::assertFalse($this->browser->getResponse()->headers->has(key: 'Location'));
            self::assertFalse($this->browser->getResponse()->headers->has(key: 'Content-Disposition'));
        }

        $this->browser->request(method: 'GET', uri: '/media/default/0001/01/' . $media->getProviderReference());
        self::assertResponseStatusCodeSame(expectedCode: $allowed ? 200 : 403);
        self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective(key: 'no-store'));
    }
}
