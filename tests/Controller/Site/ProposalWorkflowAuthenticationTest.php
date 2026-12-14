<?php

namespace Capco\Tests\Controller\Site;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ProposalPublicationStatus;
use Capco\Tests\Mailer\EmailWebTestCase;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DomCrawler\Crawler;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises email-only edits, independent mailbox proof and denied credential reuse through HTTP.
 */
final class ProposalWorkflowAuthenticationTest extends EmailWebTestCase
{
    private ?string $confirmationUrl = null;

    protected function tearDown(): void
    {
        if ($this->confirmationUrl) {
            $token = basename(path: (string) parse_url(url: (string) $this->confirmationUrl, component: PHP_URL_PATH));
            self::getContainer()->get(id: 'snc_redis.default')->del('proposal_workflow_authentication:' . hash(algo: 'sha256', data: $token));
        }
        parent::tearDown();
    }

    public function testEmailLinkDoesNotGrantIdentityBeforeIndependentMailboxProof(): void
    {
        [$participant, $proposal] = $this->proposal();
        $sibling = (new Proposal())->setTitle(title: 'Other private draft')->setProposalForm(proposalForm: $proposal->getProposalForm())->setParticipant(participant: $participant)->setDraft(draft: true)->setEmailToken(emailToken: 'another-email-token');
        $this->em->persist($sibling);
        $this->em->flush();

        $result = $this->submit(proposal: $proposal, emailToken: 'proposal-only-token');
        $this->assertAuthenticationEmail(participant: $participant);
        self::assertTrue($result['changeProposalContent']['participantAuthenticationRequired']);
        self::assertNull($this->browser->getCookieJar()->get(name: 'CapcoParticipant'));
        self::assertStringNotContainsString($participant->getToken(), json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));
        self::assertNotNull($this->confirmationUrl);
        self::assertStringNotContainsString($this->confirmationUrl, json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));

        $denied = $this->graphResponse(query: 'mutation($input:ChangeProposalContentInput!){changeProposalContent(input:$input){proposal{id}}}', variables: ['input' => [
            'id' => GlobalId::toGlobalId(type: 'Proposal', id: $sibling->getId()), 'title' => 'Forbidden change', 'emailToken' => 'proposal-only-token',
        ]]);
        self::assertSame(sprintf('Unknown proposal with id "%s"', GlobalId::toGlobalId(type: 'Proposal', id: $sibling->getId())), $denied['errors'][0]['message']);
        self::assertSame(['changeProposalContent'], $denied['errors'][0]['path']);
        self::assertSame('Other private draft', $this->em->getConnection()->fetchOne(query: 'SELECT title FROM proposal WHERE id = ?', params: [$sibling->getId()]));
        $denied = $this->graphResponse(query: 'mutation($input:ValidateContributionInput!){validateContribution(input:$input){redirectUrl}}', variables: ['input' => [
            'contributionId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()), 'token' => 'proposal-only-token',
        ]]);
        self::assertSame('You must be logged in or send a valid participant token', $denied['errors'][0]['message']);
        self::assertSame(['validateContribution'], $denied['errors'][0]['path']);
        self::assertSame('MISSING_REQUIREMENTS', $this->em->getConnection()->fetchOne(query: 'SELECT completion_status FROM proposal WHERE id = ?', params: [$proposal->getId()]));
        self::assertNull($this->browser->getCookieJar()->get(name: 'CapcoParticipant'));

        $this->browser->request(method: 'GET', uri: '/proposal-workflow/authenticate/proposal-only-token');
        self::assertResponseStatusCodeSame(expectedCode: 404);
        self::assertNull($this->browser->getCookieJar()->get(name: 'CapcoParticipant'));

        $this->browser->request(method: 'GET', uri: parse_url(url: $this->confirmationUrl, component: PHP_URL_PATH) . 'tampered');
        self::assertResponseStatusCodeSame(expectedCode: 404);
        self::assertNull($this->browser->getCookieJar()->get(name: 'CapcoParticipant'));

        $this->browser->request(method: 'GET', uri: $this->confirmationUrl);
        self::assertResponseStatusCodeSame(expectedCode: 302);
        self::assertSame(base64_encode(string: $participant->getToken()), $this->browser->getCookieJar()->get(name: 'CapcoParticipant')->getValue());
        self::assertStringContainsString('contributionId=' . urlencode(string: GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId())), $this->browser->getResponse()->headers->get(key: 'Location'));
        $validated = $this->graphql(query: 'mutation($input:ValidateContributionInput!){validateContribution(input:$input){redirectUrl}}', variables: ['input' => [
            'contributionId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()), 'token' => base64_encode(string: $participant->getToken()),
        ]]);
        self::assertNotEmpty($validated['validateContribution']['redirectUrl']);
        $this->browser->request(method: 'GET', uri: $this->confirmationUrl);
        self::assertResponseStatusCodeSame(expectedCode: 404);
    }

    public function testParticipantEmailConfirmationKeepsProposalFiledWithPriorModerationUnpublished(): void
    {
        [$participant, $proposal] = $this->proposal(isProposalModerationEnabled: true);
        $step = $proposal->getStep();
        self::assertNotNull($step);

        self::assertTrue($this->submit(proposal: $proposal, emailToken: 'proposal-only-token')['changeProposalContent']['participantAuthenticationRequired']);
        $this->assertAuthenticationEmail(participant: $participant);

        $this->browser->request(method: 'GET', uri: $this->confirmationUrl);
        self::assertResponseStatusCodeSame(expectedCode: 302);
        $validated = $this->graphql(query: 'mutation($input:ValidateContributionInput!){validateContribution(input:$input){redirectUrl}}', variables: ['input' => [
            'contributionId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
            'token' => base64_encode(string: $participant->getToken()),
        ]]);
        self::assertNotEmpty($validated['validateContribution']['redirectUrl']);

        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertFalse($proposal->isPublished());
        self::assertSame(ProposalPublicationStatus::MODERATED, $proposal->getPublicationStatus());
    }

    public function testParticipantEmailConfirmationPublishesProposalFiledBeforePriorModerationWasActivated(): void
    {
        [$participant, $proposal] = $this->proposal(isProposalModerationEnabled: false);
        $step = $proposal->getStep();
        self::assertNotNull($step);
        self::assertTrue($this->submit(proposal: $proposal, emailToken: 'proposal-only-token')['changeProposalContent']['participantAuthenticationRequired']);
        $this->assertAuthenticationEmail(participant: $participant);
        $step->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
        $this->em->flush();

        $this->browser->request(method: 'GET', uri: $this->confirmationUrl);
        self::assertResponseStatusCodeSame(expectedCode: 302);
        $validated = $this->graphql(query: 'mutation($input:ValidateContributionInput!){validateContribution(input:$input){redirectUrl}}', variables: ['input' => [
            'contributionId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
            'token' => base64_encode(string: $participant->getToken()),
        ]]);
        self::assertNotEmpty($validated['validateContribution']['redirectUrl']);

        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertTrue($proposal->isPublished());
        self::assertSame(ProposalPublicationStatus::PUBLISHED, $proposal->getPublicationStatus());
    }

    public function testParticipantWorkflowDoesNotCompleteOrPublishTheProposalBeforeEmailConfirmation(): void
    {
        [$participant, $proposal] = $this->proposal(isProposalModerationEnabled: true);
        $step = $proposal->getStep();
        self::assertNotNull($step);

        self::assertTrue($this->submit(proposal: $proposal, emailToken: 'proposal-only-token')['changeProposalContent']['participantAuthenticationRequired']);
        self::assertSame(ContributionCompletionStatus::MISSING_REQUIREMENTS, $proposal->getCompletionStatus());
        self::assertFalse($proposal->isPublished());
        self::assertSame(ProposalPublicationStatus::UNPUBLISHED, $proposal->getPublicationStatus());
        $this->assertAuthenticationEmail(participant: $participant);
    }

    public function testSavingIncompleteDraftDoesNotRequireAuthenticationEmail(): void
    {
        [, $proposal] = $this->proposal();

        $result = $this->submit(proposal: $proposal, emailToken: 'proposal-only-token', draft: true);

        self::assertFalse($result['changeProposalContent']['participantAuthenticationRequired']);
        self::assertCount(0, $this->emails->messages);
        self::assertNull($this->browser->getCookieJar()->get(name: 'CapcoParticipant'));
        self::assertSame('Updated draft', $this->em->getConnection()->fetchOne(query: 'SELECT title FROM proposal WHERE id = ?', params: [$proposal->getId()]));
    }

    public function testMatchingParticipantCookieDoesNotRequireAnotherEmail(): void
    {
        [$participant, $proposal] = $this->proposal();
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: base64_encode(string: $participant->getToken()), expires: null, path: '/', domain: 'capco.test', secure: true));
        self::assertFalse($this->submit(proposal: $proposal, emailToken: 'proposal-only-token')['changeProposalContent']['participantAuthenticationRequired']);
        self::assertCount(0, $this->emails->messages);
        self::assertIsString($this->em->getConnection()->fetchOne(
            query: 'SELECT last_contributed_at FROM participant WHERE id = ?',
            params: [$participant->getId()]
        ));
    }

    public function testAnotherParticipantCookieIsNotReplacedByTheProposalEmailLink(): void
    {
        [$participant, $proposal] = $this->proposal();
        $other = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 32)));
        $this->em->persist($other);
        $this->em->flush();
        $cookie = base64_encode(string: $other->getToken());
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: $cookie, expires: null, path: '/', domain: 'capco.test', secure: true));

        self::assertTrue($this->submit(proposal: $proposal, emailToken: 'proposal-only-token')['changeProposalContent']['participantAuthenticationRequired']);
        $this->assertAuthenticationEmail(participant: $participant);
        self::assertSame($cookie, $this->browser->getCookieJar()->get(name: 'CapcoParticipant')->getValue());
    }

    public function testExpiredMailboxProofCannotAuthenticate(): void
    {
        [$participant, $proposal] = $this->proposal();
        $this->submit(proposal: $proposal, emailToken: 'proposal-only-token');
        $this->assertAuthenticationEmail(participant: $participant);
        $token = basename(path: (string) parse_url(url: (string) $this->confirmationUrl, component: PHP_URL_PATH));
        $redis = self::getContainer()->get(id: 'snc_redis.default');
        $key = 'proposal_workflow_authentication:' . hash(algo: 'sha256', data: $token);
        self::assertGreaterThan(0, $redis->ttl($key));
        self::assertLessThanOrEqual(900, $redis->ttl($key));
        $redis->expire($key, 0);
        $this->browser->request(method: 'GET', uri: $this->confirmationUrl);
        self::assertResponseStatusCodeSame(expectedCode: 404);
        self::assertNull($this->browser->getCookieJar()->get(name: 'CapcoParticipant'));
    }

    /** @return array{Participant, Proposal} */
    private function proposal(bool $isProposalModerationEnabled = false): array
    {
        $participant = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 32)))->setEmail(email: 'workflow-proof@example.test')->setUsername(username: 'Participant');
        $participant->setConsentInternalCommunication(consentInternalCommunication: true);
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm4');
        $form->getStep()->setEndAt(endAt: new \DateTime(datetime: '+1 year'));
        $form->getStep()->setIsProposalModerationEnabled(isProposalModerationEnabled: $isProposalModerationEnabled);
        $form->getStep()->getRequirements()->clear();
        $form->getStep()->setPrivate(private: false);
        $form->getStep()->getProject()->setVisibility(visibility: 2);
        $proposal = (new Proposal())->setTitle(title: 'Email draft')->setBody(body: 'Draft body')->setProposalForm(proposalForm: $form)->setParticipant(participant: $participant)->setDraft(draft: true)->setEmailToken(emailToken: 'proposal-only-token')->setMissingRequirementsStatus();
        $this->em->persist($participant);
        $this->em->persist($proposal);
        $this->em->flush();

        return [$participant, $proposal];
    }

    private function assertAuthenticationEmail(Participant $participant): void
    {
        self::assertCount(1, $this->emails->messages);
        $email = $this->emails->messages[0];
        self::assertCount(1, $email->getTo());
        self::assertSame($participant->getEmail(), $email->getTo()[0]->getAddress());
        $links = array_values(array: array_unique(array: (new Crawler(node: (string) $email->getHtmlBody()))->filter(selector: 'a[href*="/proposal-workflow/authenticate/"]')->extract(attributes: ['href'])));
        self::assertCount(1, $links);
        $this->confirmationUrl = $links[0];
        self::assertNotNull($this->confirmationUrl);
        self::assertSame('https', parse_url(url: (string) $this->confirmationUrl, component: PHP_URL_SCHEME));
        self::assertSame('capco.test', parse_url(url: (string) $this->confirmationUrl, component: PHP_URL_HOST));
    }

    /** @return array<string, mixed> */
    private function submit(Proposal $proposal, string $emailToken, bool $draft = false): array
    {
        return $this->graphql(query: 'mutation($input:ChangeProposalContentInput!){changeProposalContent(input:$input){participantAuthenticationRequired proposal{id}}}', variables: ['input' => [
            'id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()), 'title' => 'Updated draft', 'draft' => $draft, 'emailToken' => $emailToken,
        ]]);
    }
}
