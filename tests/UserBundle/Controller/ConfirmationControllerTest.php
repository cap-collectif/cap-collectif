<?php

namespace Capco\Tests\UserBundle\Controller;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Enum\ProposalPublicationStatus;
use Capco\AppBundle\Service\Encryptor;
use Capco\AppBundle\Service\ParticipationWorkflow\ParticipationCookieManager;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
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
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class ConfirmationControllerTest extends IdentityWebTestCase
{
    public function testConfirmationConsumesTokenAndAuthenticatesTheAccount(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $token = str_repeat(string: 'a', times: 43);
        $user->setEnabled(enabled: false)->setConfirmationToken(confirmationToken: $token);
        $this->em->flush();
        $this->browser->request(method: 'GET', uri: '/account/email_confirmation/' . $token);
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertNull($this->reload(id: $id)->getConfirmationToken());
        self::assertNotNull($this->reload(id: $id)->getConfirmedAccountAt());
        self::assertTrue($this->reload(id: $id)->isEnabled());
        $this->assertViewer(authenticated: true, userId: $id);
    }

    public function testEmailConfirmationPublishesProposalFiledBeforePriorModerationWasActivated(): void
    {
        $proposal = $this->em->find(className: Proposal::class, id: 'proposal35');
        self::assertInstanceOf(Proposal::class, $proposal);
        $step = $proposal->getStep();
        self::assertNotNull($step);
        $author = $this->em->find(className: User::class, id: 'userNotConfirmedWithContributions');
        self::assertInstanceOf(User::class, $author);
        $token = $author->getConfirmationToken();
        self::assertNotNull($token);
        self::assertFalse($author->isEmailConfirmed());
        $step->setIsProposalModerationEnabled(isProposalModerationEnabled: false);
        $this->em->flush();

        $step->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
        $this->em->flush();

        self::assertFalse($proposal->isPublished());
        self::assertSame(ProposalPublicationStatus::UNPUBLISHED, $proposal->getPublicationStatus());

        $this->browser->request(method: 'GET', uri: '/account/email_confirmation/' . $token);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: 'proposal35');
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertTrue($proposal->isPublished());
        self::assertSame(ProposalPublicationStatus::PUBLISHED, $proposal->getPublicationStatus());
    }

    public function testEmailConfirmationStartsPriorModerationForAProposalFiledByAnUnconfirmedAuthor(): void
    {
        $author = $this->account()->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm1');
        self::assertInstanceOf(ProposalForm::class, $form);
        $step = $form->getStep();
        self::assertNotNull($step);
        $step->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
        $proposal = (new Proposal())
            ->setTitle(title: 'Proposal filed after prior moderation activation')
            ->setBody(body: 'Pending email confirmation')
            ->setAuthor(author: $author)
            ->setProposalForm(proposalForm: $form)
            ->setDraft(draft: false)
        ;
        $author->getProposals()->add($proposal);
        $this->em->persist($proposal);
        $this->em->flush();

        self::assertTrue($proposal->requiresPriorModeration());
        self::assertTrue($proposal->isAwaitingEmailConfirmationForPriorModeration());
        self::assertFalse($proposal->isIndexable());
        self::assertFalse($proposal->isPublished());
        self::assertSame(ProposalPublicationStatus::UNPUBLISHED, $proposal->getPublicationStatus());
        self::assertSame([], $this->messages);

        $this->browser->request(method: 'GET', uri: '/account/email_confirmation/' . $author->getConfirmationToken());

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertTrue($proposal->requiresPriorModeration());
        self::assertFalse($proposal->isAwaitingEmailConfirmationForPriorModeration());
        self::assertTrue($proposal->isIndexable());
        self::assertTrue($proposal->isPendingPriorModerationDecision());
        self::assertFalse($proposal->isPublished());
        self::assertSame(ProposalPublicationStatus::MODERATED, $proposal->getPublicationStatus());
        self::assertSame([
            [
                'type' => CapcoAppBundleMessagesTypes::PROPOSAL_CREATE,
                'body' => ['proposalId' => $proposal->getId()],
            ],
        ], $this->messages);
    }

    /** @dataProvider accountConfirmationPaths */
    public function testAccountConfirmationPublishesOnlyItsAuthorsAssociatedContent(string $path): void
    {
        $author = $this->account()->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43))->setEnabled(enabled: false);
        $author->setNewEmailToConfirm(email: $this->uniqueEmail())->setNewEmailConfirmationToken(token: 'pending');
        $neighbor = $this->account()->setConfirmationToken(confirmationToken: str_repeat(string: 'b', times: 43));
        $proposal = $this->em->getRepository(Proposal::class)->findOneBy(criteria: []);
        self::assertNotNull($proposal);
        $comment = (new ProposalComment())->setProposal(proposal: $proposal)->setAuthor(author: $author)->setBody(body: 'Pending account contribution');
        $neighborComment = (new ProposalComment())->setProposal(proposal: $proposal)->setAuthor(author: $neighbor)->setBody(body: 'Neighbor contribution');
        $this->em->persist($comment);
        $this->em->persist($neighborComment);
        $this->em->flush();
        $commentId = $comment->getId();
        $neighborCommentId = $neighborComment->getId();
        $neighborId = $neighbor->getId();
        $this->em->clear();

        $this->browser->request(method: 'GET', uri: $path);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('/', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->em->clear();
        $comment = $this->em->find(className: ProposalComment::class, id: $commentId);
        self::assertNotNull($comment->getPublishedAt());
        self::assertSame('Pending account contribution', $comment->getBody());
        $neighborComment = $this->em->find(className: ProposalComment::class, id: $neighborCommentId);
        self::assertNull($neighborComment->getPublishedAt());
        self::assertSame('Neighbor contribution', $neighborComment->getBody());
        self::assertSame(str_repeat(string: 'b', times: 43), $this->reload(id: $neighborId)->getConfirmationToken());
    }

    /** @return iterable<string, array{string}> */
    public static function accountConfirmationPaths(): iterable
    {
        yield 'initial email confirmation' => ['/account/email_confirmation/' . str_repeat(string: 'a', times: 43)];

        yield 'pending email confirms an unconfirmed account' => ['/account/new_email_confirmation/pending'];
    }

    /** @dataProvider unknownConfirmationUrls */
    public function testUnknownTokensLeavePendingAccountChangesUntouched(string $path): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43))->setNewEmailToConfirm(email: $this->uniqueEmail())->setNewEmailConfirmationToken(token: 'pending');
        $this->em->flush();
        $this->browser->request(method: 'GET', uri: $path);
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $user = $this->reload(id: $id);
        self::assertSame($email, $user->getEmail());
        self::assertSame(str_repeat(string: 'a', times: 43), $user->getConfirmationToken());
        self::assertSame('pending', $user->getNewEmailConfirmationToken());
        $this->assertViewer(authenticated: false);
    }

    /** @return iterable<string, array{string}> */
    public static function unknownConfirmationUrls(): iterable
    {
        yield 'unknown account token' => ['/account/email_confirmation/' . str_repeat(string: 'b', times: 43)];

        yield 'unknown pending email token' => ['/account/new_email_confirmation/missing'];
    }

    public function testNewEmailConfirmationReplacesEmailAndConsumesPendingChange(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $this->uniqueEmail();
        $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43))->setNewEmailToConfirm(email: $email)->setNewEmailConfirmationToken(token: 'pending');
        $this->em->flush();
        $this->browser->request(method: 'GET', uri: '/account/new_email_confirmation/pending');
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $user = $this->reload(id: $id);
        self::assertSame($email, $user->getEmail());
        self::assertNull($user->getNewEmailToConfirm());
        self::assertNull($user->getNewEmailConfirmationToken());
        self::assertNull($user->getConfirmationToken());
        self::assertTrue($user->isEmailConfirmed());
        $this->assertViewer(authenticated: true, userId: $id);
    }

    public function testAnonymousCommentConfirmationConsumesOnlyItsToken(): void
    {
        $proposal = $this->em->getRepository(Proposal::class)->findOneBy(criteria: []);
        $comment = (new ProposalComment())->setProposal(proposal: $proposal)->setBody(body: 'Retained comment')->setAuthorEmail(authorEmail: $this->uniqueEmail())->setConfirmationToken(confirmationToken: 'comment-token');
        $this->em->persist($comment);
        $this->em->flush();
        $id = $comment->getId();
        $this->browser->request(method: 'GET', uri: '/comment/email_confirmation/comment-token');
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->em->clear();
        $comment = $this->em->find(className: ProposalComment::class, id: $id);
        self::assertNull($comment->getConfirmationToken());
        self::assertSame('Retained comment', $comment->getBody());
    }

    public function testParticipantConfirmationPersistsEmailAndUsesRequestedRedirect(): void
    {
        $email = $this->uniqueEmail();
        $participant = (new Participant())->setToken(token: 'participation-token')->setEmail(email: $this->uniqueEmail())->setConfirmationToken(confirmationToken: 'unconfirmed')->setNewEmailToConfirm(newEmailToConfirm: $email)->setNewEmailConfirmationToken(newEmailConfirmationToken: 'participant-confirmation');
        $this->em->persist($participant);
        $this->em->flush();
        $id = $participant->getId();
        $cookies = self::getContainer()->get(id: Encryptor::class)->encryptData('{}');
        $this->browser->request(method: 'GET', uri: '/participant/new_email_confirmation/participant-confirmation', parameters: ['redirectUrl' => '/projects', 'participationCookies' => $cookies]);
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('/projects', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: $id);
        self::assertSame($email, $participant->getEmail());
        self::assertNull($participant->getNewEmailToConfirm());
        self::assertNull($participant->getNewEmailConfirmationToken());
        self::assertTrue($participant->isEmailConfirmed());
    }

    public function testParticipantConfirmationPromotesDeferredModeratedProposalExactlyOnce(): void
    {
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm1');
        self::assertInstanceOf(ProposalForm::class, $form);
        $step = $form->getStep();
        self::assertNotNull($step);
        $step->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
        $participant = (new Participant())
            ->setToken(token: 'participant-' . bin2hex(string: random_bytes(length: 8)))
            ->setEmail(email: $this->uniqueEmail())
            ->setConfirmationToken(confirmationToken: 'unconfirmed')
            ->setNewEmailToConfirm(newEmailToConfirm: $this->uniqueEmail())
            ->setNewEmailConfirmationToken(newEmailConfirmationToken: 'participant-moderation-confirmation')
        ;
        $proposal = (new Proposal())
            ->setTitle(title: 'Proposal waiting for participant confirmation')
            ->setBody(body: 'Pending participant email confirmation')
            ->setProposalForm(proposalForm: $form)
            ->setDraft(draft: false)
        ;
        $participant->addProposal(proposal: $proposal);
        $this->em->persist($participant);
        $this->em->persist($proposal);
        $this->em->flush();

        self::assertTrue($proposal->requiresPriorModeration());
        self::assertTrue($proposal->isAwaitingEmailConfirmationForPriorModeration());
        $cookies = self::getContainer()->get(id: Encryptor::class)->encryptData('{}');
        $this->browser->request(method: 'GET', uri: '/participant/new_email_confirmation/participant-moderation-confirmation', parameters: ['participationCookies' => $cookies]);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertTrue($proposal->requiresPriorModeration());
        self::assertFalse($proposal->isAwaitingEmailConfirmationForPriorModeration());
        self::assertTrue($proposal->isPendingPriorModerationDecision());
        self::assertFalse($proposal->isPublished());
        self::assertSame([
            [
                'type' => CapcoAppBundleMessagesTypes::PROPOSAL_CREATE,
                'body' => ['proposalId' => $proposal->getId()],
            ],
        ], $this->messages);
    }

    public function testConfirmedParticipantTransferDoesNotRepublishItsModeratedProposal(): void
    {
        [$sourceId, $proposalId, $targetId, $token] = $this->prepareAccountConfirmationWithParticipantProposal(sourceConfirmed: true, closed: false);

        $this->browser->request(method: 'GET', uri: '/account/email_confirmation/' . $token);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposalId);
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertSame($targetId, $proposal->getAuthor()?->getId());
        self::assertNull($proposal->getParticipant());
        self::assertNotNull($this->em->find(className: Participant::class, id: $sourceId));
        self::assertSame([], $this->messages);
    }

    public function testUnconfirmedParticipantProposalSkippedByAClosedStepDoesNotPublishAnEvent(): void
    {
        [$sourceId, $proposalId, $targetId, $token] = $this->prepareAccountConfirmationWithParticipantProposal(sourceConfirmed: false, closed: true);

        $this->browser->request(method: 'GET', uri: '/account/email_confirmation/' . $token);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposalId);
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertSame($sourceId, $proposal->getParticipant()?->getId());
        self::assertSame([], $this->messages);
        self::assertTrue($this->reload(id: $targetId)->isEmailConfirmed());
    }

    public function testUnconfirmedParticipantProposalTransferredAtAccountConfirmationPublishesExactlyOnce(): void
    {
        [, $proposalId, $targetId, $token] = $this->prepareAccountConfirmationWithParticipantProposal(sourceConfirmed: false, closed: false);

        $this->browser->request(method: 'GET', uri: '/account/email_confirmation/' . $token);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposalId);
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertSame($targetId, $proposal->getAuthor()?->getId());
        self::assertNull($proposal->getParticipant());
        self::assertTrue($proposal->isPendingPriorModerationDecision());
        self::assertSame([
            [
                'type' => CapcoAppBundleMessagesTypes::PROPOSAL_CREATE,
                'body' => ['proposalId' => $proposalId],
            ],
        ], $this->messages);

        $this->browser->request(method: 'GET', uri: '/account/email_confirmation/' . $token);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertCount(1, $this->messages);
    }

    public function testUnknownParticipantTokenLeavesPendingEmailUntouched(): void
    {
        $email = $this->uniqueEmail();
        $pendingEmail = $this->uniqueEmail();
        $participant = (new Participant())->setToken(token: 'participant-' . bin2hex(string: random_bytes(length: 8)))->setEmail(email: $email)->setConfirmationToken(confirmationToken: 'unconfirmed')->setNewEmailToConfirm(newEmailToConfirm: $pendingEmail)->setNewEmailConfirmationToken(newEmailConfirmationToken: 'pending');
        $this->em->persist($participant);
        $this->em->flush();
        $id = $participant->getId();

        $this->browser->request(method: 'GET', uri: '/participant/new_email_confirmation/missing');

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('/', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: $id);
        self::assertSame($email, $participant->getEmail());
        self::assertSame($pendingEmail, $participant->getNewEmailToConfirm());
        self::assertSame('pending', $participant->getNewEmailConfirmationToken());
        self::assertSame('unconfirmed', $participant->getConfirmationToken());
        self::assertFalse($participant->isEmailConfirmed());
    }

    /** @return array{string, string, string, string} */
    private function prepareAccountConfirmationWithParticipantProposal(bool $sourceConfirmed, bool $closed): array
    {
        $email = $this->uniqueEmail();
        $target = $this->account(email: $email)->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $source = (new Participant())
            ->setToken(token: 'participant-' . bin2hex(string: random_bytes(length: 8)))
            ->setEmail(email: $email)
            ->setConfirmationToken(confirmationToken: $sourceConfirmed ? null : 'unconfirmed')
        ;
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm1');
        self::assertInstanceOf(ProposalForm::class, $form);
        $step = $form->getStep();
        self::assertNotNull($step);
        $step->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
        $step->setTimeless(timeless: !$closed);
        if ($closed) {
            $step->setStartAt(startAt: new \DateTime(datetime: '-2 days'))->setEndAt(endAt: new \DateTime(datetime: '-1 day'));
        }
        foreach ($step->getRequirements()->toArray() as $requirement) {
            $step->removeRequirement(requirement: $requirement);
        }
        $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::SSO)->setPosition(position: 0));
        $proposal = (new Proposal())
            ->setTitle(title: 'Participant proposal pending account confirmation')
            ->setBody(body: 'Pending prior moderation')
            ->setProposalForm(proposalForm: $form)
            ->setDraft(draft: false)
            ->setRequiresPriorModeration(requiresPriorModeration: true)
        ;
        $source->addProposal(proposal: $proposal);
        $this->em->persist($source);
        $this->em->persist($proposal);
        $this->em->flush();
        $this->browser->getCookieJar()->set(cookie: new Cookie(
            name: ParticipationCookieManager::PARTICIPANT_COOKIE,
            value: base64_encode(string: $source->getToken()),
            expires: null,
            path: '/',
            domain: 'capco.test',
            secure: true
        ));

        return [$source->getId(), $proposal->getId(), $target->getId(), str_repeat(string: 'a', times: 43)];
    }
}
