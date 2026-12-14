<?php

namespace Capco\Tests\Controller\Site;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\Tests\IdentityWebTestCase;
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
 * @phpunit-reason Checks incomplete draft access over HTTP with transactional fixture changes.
 */
final class ProposalDraftAccessTest extends IdentityWebTestCase
{
    /** @dataProvider viewers */
    public function testIncompleteDraftAccess(string $viewer, int $expectedStatus, bool $draft = true): void
    {
        $proposal = $this->em->find(className: Proposal::class, id: 'proposal20');
        $proposal->setMissingRequirementsStatus();
        $proposal->setSlug(slug: 'incomplete-draft-' . bin2hex(string: random_bytes(length: 8)));
        $proposal->setDraft(draft: $draft);
        $author = $proposal->getAuthor();
        $url = self::getContainer()->get(id: 'router')->generate('app_project_show_proposal', [
            'projectSlug' => $proposal->getProject()->getSlug(),
            'stepSlug' => $proposal->getStep()->getSlug(),
            'proposalSlug' => $proposal->getSlug(),
        ]);
        $this->em->flush();
        $this->em->clear();

        if ('author' === $viewer) {
            $this->browser->loginUser(user: $author, firewallContext: 'main');
        } elseif ('other' === $viewer) {
            $this->browser->loginUser(user: $this->account(), firewallContext: 'main');
        }

        $this->browser->request(method: 'GET', uri: $url);

        self::assertResponseStatusCodeSame(expectedCode: $expectedStatus);
    }

    /** @return iterable<string, array{0: string, 1: int, 2?: bool}> */
    public static function viewers(): iterable
    {
        yield 'author' => ['author', 200];

        yield 'another user' => ['other', 404];

        yield 'anonymous visitor' => ['anonymous', 404];

        yield 'incomplete non-draft' => ['author', 404, false];
    }

    /** @dataProvider participantCredentials */
    public function testParticipantDraftPageAccess(string $credential, bool $completed, bool $allowed): void
    {
        [$proposal, $token] = $this->participantDraft(credential: $credential, completed: $completed);
        if (null !== $token) {
            $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: $token, expires: null, path: '/', domain: 'capco.test', secure: true));
        }
        $url = self::getContainer()->get(id: 'router')->generate('app_project_show_proposal', [
            'projectSlug' => $proposal->getProject()->getSlug(),
            'stepSlug' => $proposal->getStep()->getSlug(),
            'proposalSlug' => $proposal->getSlug(),
        ]);

        $this->browser->request(method: 'GET', uri: $url);

        self::assertResponseStatusCodeSame(expectedCode: $allowed ? 200 : 404);
        if (!$allowed) {
            self::assertStringNotContainsString($proposal->getBody(), (string) $this->browser->getResponse()->getContent());
        }
    }

    /** @dataProvider participantCredentials */
    public function testParticipantDraftGraphqlAccess(string $credential, bool $completed, bool $allowed): void
    {
        [$proposal, $token] = $this->participantDraft(credential: $credential, completed: $completed);

        $data = $this->graphql(query: 'query($slug: String!, $token: String) { proposalFromSlug(slug: $slug, participantToken: $token) { title body } }', variables: [
            'slug' => $proposal->getSlug(), 'token' => $token,
        ]);

        self::assertSame($allowed ? ['title' => $proposal->getTitle(), 'body' => $proposal->getBody()] : null, $data['proposalFromSlug']);
    }

    /** @return iterable<string, array{string, bool, bool}> */
    public static function participantCredentials(): iterable
    {
        foreach ([false, true] as $completed) {
            $status = $completed ? 'completed' : 'missing requirements';

            yield $status . ' without credentials' => ['none', $completed, false];

            yield $status . ' with owner token' => ['owner', $completed, true];

            yield $status . ' with another participant token' => ['other', $completed, false];

            yield $status . ' with proposal email token' => ['email', $completed, false];
        }
    }

    /** @return array{Proposal, ?string} */
    private function participantDraft(string $credential, bool $completed): array
    {
        $participant = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 32)));
        $other = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 32)));
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm4');
        $form->getStep()->setPrivate(private: false);
        $form->getStep()->getProject()->setVisibility(visibility: 2);
        $proposal = (new Proposal())->setTitle(title: 'Participant draft')->setBody(body: 'Confidential draft body')
            ->setSlug(slug: 'participant-draft-' . bin2hex(string: random_bytes(length: 8)))
            ->setProposalForm(proposalForm: $form)->setParticipant(participant: $participant)->setDraft(draft: true)
            ->setEmailToken(emailToken: bin2hex(string: random_bytes(length: 32)))
        ;
        if (!$completed) {
            $proposal->setMissingRequirementsStatus();
        }
        $this->em->persist($participant);
        $this->em->persist($other);
        $this->em->persist($proposal);
        $this->em->flush();

        $token = match ($credential) {
            'owner' => base64_encode(string: $participant->getToken()),
            'other' => base64_encode(string: $other->getToken()),
            'email' => base64_encode(string: (string) $proposal->getEmailToken()),
            default => null,
        };
        $this->em->clear();

        return [$proposal, $token];
    }
}
