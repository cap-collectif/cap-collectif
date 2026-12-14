<?php

namespace Capco\Tests\Controller\Site;

use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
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
 * @phpunit-reason Verifies the scope of the email token over HTTP and GraphQL.
 */
final class ProposalPendingEmailTokenAccessTest extends IdentityWebTestCase
{
    /** @dataProvider emailTokenCases */
    public function testPageAccess(string $state, string $credential, bool $allowed): void
    {
        [$proposal, $token] = $this->proposal(state: $state, credential: $credential);
        $params = [
            'projectSlug' => $proposal->getProject()->getSlug(),
            'stepSlug' => $proposal->getStep()->getSlug(),
            'proposalSlug' => $proposal->getSlug(),
        ];
        if (null !== $token) {
            $params['token'] = $token;
        }
        $url = self::getContainer()->get(id: 'router')->generate('app_project_show_proposal', $params);

        $this->browser->request(method: 'GET', uri: $url);

        if ($allowed) {
            self::assertResponseIsSuccessful();
            self::assertStringContainsString('no-store', (string) $this->browser->getResponse()->headers->get(key: 'Cache-Control'));
            self::assertStringContainsString('private', (string) $this->browser->getResponse()->headers->get(key: 'Cache-Control'));
            self::assertSame('no-referrer', $this->browser->getResponse()->headers->get(key: 'Referrer-Policy'));
        } else {
            self::assertContains($this->browser->getResponse()->getStatusCode(), [403, 404]);
            self::assertStringNotContainsString('Private pending email token test', (string) $this->browser->getResponse()->getContent());
        }
    }

    /** @dataProvider emailTokenCases */
    public function testGraphqlAccess(string $state, string $credential, bool $allowed): void
    {
        [$proposal, $token] = $this->proposal(state: $state, credential: $credential);
        $data = $this->graphql(query: 'query($slug: String!, $token: String) { proposalFromSlug(slug: $slug, emailToken: $token) { title body } }', variables: [
            'slug' => $proposal->getSlug(),
            'token' => $token,
        ]);

        self::assertSame($allowed ? ['title' => 'Private pending email token test', 'body' => 'Confidential body'] : null, $data['proposalFromSlug']);
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function emailTokenCases(): iterable
    {
        yield 'pending with valid token' => ['pending', 'valid', true];

        yield 'pending with no token' => ['pending', 'none', false];

        yield 'pending with incorrect token' => ['pending', 'wrong', false];

        yield 'pending with another proposal token' => ['pending', 'other', false];

        yield 'draft with valid token' => ['draft', 'valid', false];

        yield 'incomplete with valid token' => ['incomplete', 'valid', false];

        yield 'unconfirmed email with valid token' => ['unconfirmed', 'valid', false];

        yield 'deleted with valid token' => ['deleted', 'valid', false];

        yield 'archived with valid token' => ['archived', 'valid', false];

        yield 'trashed with valid token' => ['trashed', 'valid', false];
    }

    public function testCorrectEmailTokenWorksWithAnotherParticipantCookie(): void
    {
        [$proposal, $token] = $this->proposal(state: 'pending', credential: 'valid');
        $other = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 32)));
        $this->em->persist($other);
        $this->em->flush();
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: base64_encode(string: $other->getToken()), expires: null, path: '/', domain: 'capco.test', secure: true));
        $url = self::getContainer()->get(id: 'router')->generate('app_project_show_proposal', [
            'projectSlug' => $proposal->getProject()->getSlug(),
            'stepSlug' => $proposal->getStep()->getSlug(),
            'proposalSlug' => $proposal->getSlug(),
            'token' => $token,
        ]);

        $this->browser->request(method: 'GET', uri: $url);
        self::assertResponseIsSuccessful();

        $data = $this->graphql(query: 'query($slug: String!, $token: String) { proposalFromSlug(slug: $slug, emailToken: $token) { title } }', variables: [
            'slug' => $proposal->getSlug(),
            'token' => $token,
        ]);
        self::assertSame(['title' => 'Private pending email token test'], $data['proposalFromSlug']);
    }

    public function testEmailTokenDoesNotGrantAccessToAnotherAuthenticatedUser(): void
    {
        [$proposal, $token] = $this->proposal(state: 'pending', credential: 'valid');
        $url = self::getContainer()->get(id: 'router')->generate('app_project_show_proposal', [
            'projectSlug' => $proposal->getProject()->getSlug(),
            'stepSlug' => $proposal->getStep()->getSlug(),
            'proposalSlug' => $proposal->getSlug(),
            'token' => $token,
        ]);
        $this->browser->loginUser(user: $this->account(), firewallContext: 'main');

        $this->browser->request(method: 'GET', uri: $url);
        self::assertResponseStatusCodeSame(expectedCode: 403);
        $data = $this->graphql(query: 'query($slug: String!, $token: String) { proposalFromSlug(slug: $slug, emailToken: $token) { title } }', variables: [
            'slug' => $proposal->getSlug(),
            'token' => $token,
        ]);
        self::assertNull($data['proposalFromSlug']);
    }

    /** @return array{Proposal, ?string} */
    private function proposal(string $state, string $credential): array
    {
        $participant = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 32)));
        $this->em->find(className: CollectStep::class, id: 'priorModerationStep');
        $form = $this->em->find(className: ProposalForm::class, id: 'priorModerationForm');
        $form->getStep()->setPrivate(private: false);
        $form->getStep()->getProject()->setVisibility(visibility: 2);
        $emailToken = bin2hex(string: random_bytes(length: 32));
        $proposal = (new Proposal())
            ->setTitle(title: 'Private pending email token test')
            ->setBody(body: 'Confidential body')
            ->setSlug(slug: 'pending-email-' . bin2hex(string: random_bytes(length: 8)))
            ->setProposalForm(proposalForm: $form)
            ->setParticipant(participant: $participant)
            ->setRequiresPriorModeration(requiresPriorModeration: true)
            ->setEmailToken(emailToken: $emailToken)
        ;

        if ('draft' === $state) {
            $proposal->setDraft(draft: true);
        } elseif ('incomplete' === $state) {
            $proposal->setMissingRequirementsStatus();
        } elseif ('unconfirmed' === $state) {
            $participant->setConfirmationToken(confirmationToken: bin2hex(string: random_bytes(length: 32)));
        } elseif ('archived' === $state) {
            $proposal->setIsArchived(isArchived: true);
        } elseif ('deleted' === $state) {
            $proposal->setDeletedAt(deletedAt: new \DateTime());
        } elseif ('trashed' === $state) {
            $proposal->setTrashedStatus(status: Trashable::STATUS_INVISIBLE);
            $proposal->setTrashedAt(trashedAt: new \DateTime());
        }

        $other = (new Proposal())
            ->setTitle(title: 'Another pending proposal')
            ->setBody(body: 'Another body')
            ->setSlug(slug: 'other-email-' . bin2hex(string: random_bytes(length: 8)))
            ->setProposalForm(proposalForm: $form)
            ->setParticipant(participant: $participant)
            ->setRequiresPriorModeration(requiresPriorModeration: true)
            ->setEmailToken(emailToken: bin2hex(string: random_bytes(length: 32)))
        ;
        $this->em->persist($participant);
        $this->em->persist($proposal);
        $this->em->persist($other);
        $this->em->flush();

        $token = match ($credential) {
            'valid' => $emailToken,
            'wrong' => bin2hex(string: random_bytes(length: 32)),
            'other' => $other->getEmailToken(),
            default => null,
        };

        return [$proposal, $token];
    }
}
