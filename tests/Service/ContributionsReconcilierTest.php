<?php

namespace Capco\Tests\Service;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Repository\QuestionnaireRepository;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\AppBundle\Service\ParticipationWorkflow\ContributionsReconcilier;
use Capco\AppBundle\Service\ParticipationWorkflow\ProposalReconcillier;
use Capco\AppBundle\Service\ParticipationWorkflow\ReplyReconcilier;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\FilterCollection;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Public reconciliation rules use real contributions and assert ownership and retained content.
 */
final class ContributionsReconcilierTest extends TestCase
{
    /**
     * @dataProvider requirements
     *
     * @param list<string> $types
     */
    public function testRequirementsGateIdentityConflicts(string $targetType, array $types, ?string $email, bool $confirmed, ?string $phone, bool $phoneConfirmed, bool $allowed, bool $closed): void
    {
        $source = (new Participant())->setEmail(email: $email)->setConfirmationToken(confirmationToken: $confirmed ? null : 'pending')->setPhone(phone: $phone)->setPhoneConfirmed(phoneConfirmed: $phoneConfirmed);
        $target = 'participant' === $targetType ? new Participant() : new User();
        if ('franceconnect' === $targetType) {
            $target->setFranceConnectId(franceConnectId: 'franceconnect-subject');
        }
        $target->setEmail(email: 'same@example.com')->setConfirmationToken(confirmationToken: null)->setPhone(phone: '+33601010101')->setPhoneConfirmed(phoneConfirmed: true);
        $step = (new CollectStep())->setTimeless(timeless: false)->setStartAt(startAt: new \DateTime(datetime: '2020-01-01'))->setEndAt(endAt: $closed ? new \DateTime(datetime: '2020-01-02') : null);
        foreach ($types as $type) {
            $step->addRequirement(requirement: (new Requirement())->setType(type: $type));
        }
        $proposal = (new Proposal())->setProposalForm(proposalForm: (new ProposalForm())->setStep(step: $step))->setTitle(title: 'Retained title');
        $source->addProposal(proposal: $proposal);

        $this->proposalReconciler()->reconcile(participant: $source, contributorTarget: $target);

        self::assertSame($allowed ? $target : $source, $proposal->getContributor());
        self::assertSame('Retained title', $proposal->getTitle());

        $questionnaireStep = (new QuestionnaireStep())->setTimeless(timeless: false)->setStartAt(startAt: new \DateTime(datetime: '2020-01-01'))->setEndAt(endAt: $closed ? new \DateTime(datetime: '2020-01-02') : null);
        foreach ($types as $type) {
            $questionnaireStep->addRequirement(requirement: (new Requirement())->setType(type: $type));
        }
        $questionnaire = (new Questionnaire())->setStep(step: $questionnaireStep)->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $reply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire);
        $source->addReply(reply: $reply);
        $questionnaires = $this->createStub(QuestionnaireRepository::class);
        $questionnaires->method('getWithRepliesByParticipant')->willReturn([$questionnaire]);
        $replies = $this->createStub(ReplyRepository::class);
        $replies->method('findBy')->willReturnCallback(static fn (array $criteria): array => ($criteria['participant'] ?? null) === $source ? [$reply] : []);

        (new ReplyReconcilier(em: $this->entityManager(), replyRepository: $replies, questionnaireRepository: $questionnaires))->reconcile(participant: $source, contributorTarget: $target);

        $recipient = $allowed ? $target : $source;
        self::assertSame($recipient instanceof User ? $recipient : null, $reply->getAuthor());
        self::assertSame($recipient instanceof Participant ? $recipient : null, $reply->getParticipant());
    }

    /** @return iterable<string, array{string, list<string>, ?string, bool, ?string, bool, bool, bool}> */
    public static function requirements(): iterable
    {
        yield 'FranceConnect: anonymous proposal after login' => ['franceconnect', [Requirement::FRANCE_CONNECT], null, false, null, false, true, false];

        yield 'FranceConnect: ordinary account cannot claim proposal' => ['user', [Requirement::FRANCE_CONNECT], null, false, null, false, false, false];

        yield 'FranceConnect: participant cannot claim proposal' => ['participant', [Requirement::FRANCE_CONNECT], null, false, null, false, false, false];

        yield 'FranceConnect: login takes precedence over unconfirmed email' => ['franceconnect', [Requirement::FRANCE_CONNECT, Requirement::EMAIL_VERIFIED], 'other@example.com', false, null, false, true, false];

        yield 'FranceConnect: email alone does not prove FranceConnect identity' => ['user', [Requirement::FRANCE_CONNECT, Requirement::EMAIL_VERIFIED], 'same@example.com', true, null, false, false, false];

        yield 'FranceConnect: closed step' => ['franceconnect', [Requirement::FRANCE_CONNECT], null, false, null, false, false, true];

        $cases = [
            'closed step' => [[Requirement::EMAIL_VERIFIED], 'same@example.com', true, null, false, false, true],
            'no requirement' => [[], 'same@example.com', true, '+33601010101', true, false],
            'SSO allows anonymous' => [[Requirement::SSO], null, false, null, false, true],
            'email missing' => [[Requirement::EMAIL_VERIFIED], null, false, null, false, true],
            'same confirmed email' => [[Requirement::EMAIL_VERIFIED], 'same@example.com', true, null, false, true],
            'unconfirmed email' => [[Requirement::EMAIL_VERIFIED], 'same@example.com', false, null, false, false],
            'different email' => [[Requirement::EMAIL_VERIFIED], 'other@example.com', true, null, false, false],
            'email case is significant' => [[Requirement::EMAIL_VERIFIED], 'SAME@example.com', true, null, false, false],
            'phone missing' => [[Requirement::PHONE_VERIFIED], null, true, null, false, false],
            'same confirmed phone' => [[Requirement::PHONE_VERIFIED], null, true, '+33601010101', true, true],
            'unconfirmed phone' => [[Requirement::PHONE_VERIFIED], null, true, '+33601010101', false, false],
            'different phone' => [[Requirement::PHONE_VERIFIED], null, true, '+33602020202', true, false],
            'email takes precedence over phone' => [[Requirement::EMAIL_VERIFIED, Requirement::PHONE_VERIFIED], 'other@example.com', true, '+33601010101', true, false],
            'SSO takes precedence over email' => [[Requirement::SSO, Requirement::EMAIL_VERIFIED], 'other@example.com', false, null, false, true],
        ];
        foreach (['user', 'participant'] as $target) {
            foreach ($cases as $name => $case) {
                yield $target . ': ' . $name => [$target, $case[0], $case[1], $case[2], $case[3], $case[4], $case[5], $case[6] ?? false];
            }
        }
    }

    public function testUnconfirmedTargetCannotReceiveConfirmedIdentityContributions(): void
    {
        $source = (new Participant())->setEmail(email: 'same@example.com')->setPhone(phone: '+33601010101')->setPhoneConfirmed(phoneConfirmed: true);
        $target = (new Participant())->setEmail(email: 'same@example.com')->setConfirmationToken(confirmationToken: 'pending')->setPhone(phone: '+33601010101');
        foreach ([Requirement::EMAIL_VERIFIED, Requirement::PHONE_VERIFIED] as $type) {
            $step = (new CollectStep())->setTimeless(timeless: true);
            $step->addRequirement(requirement: (new Requirement())->setType(type: $type));
            $proposal = (new Proposal())->setProposalForm(proposalForm: (new ProposalForm())->setStep(step: $step));
            $source->addProposal(proposal: $proposal);
            $this->proposalReconciler()->reconcile(participant: $source, contributorTarget: $target);
            self::assertSame($source, $proposal->getContributor());
        }
    }

    public function testContributorTransferIsIdempotentAndPreservesContent(): void
    {
        $source = new Participant();
        $target = new User();
        $collect = (new CollectStep())->setTimeless(timeless: true);
        $collect->addRequirement(requirement: (new Requirement())->setType(type: Requirement::SSO));
        $proposal = (new Proposal())->setTitle(title: 'Original title')->setBody(body: 'Original body')->setProposalForm(proposalForm: (new ProposalForm())->setStep(step: $collect));
        $questionnaireStep = (new QuestionnaireStep())->setTimeless(timeless: true);
        $questionnaireStep->addRequirement(requirement: (new Requirement())->setType(type: Requirement::SSO));
        $questionnaire = (new Questionnaire())->setStep(step: $questionnaireStep)->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $reply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire);
        $source->addProposal(proposal: $proposal)->addReply(reply: $reply);
        $questionnaires = $this->createStub(QuestionnaireRepository::class);
        $questionnaires->method('getWithRepliesByParticipant')->willReturn([$questionnaire]);
        $replies = $this->createStub(ReplyRepository::class);
        $replies->method('findBy')->willReturnCallback(static fn (array $criteria): array => isset($criteria['participant']) && $reply->getParticipant() === $criteria['participant'] ? [$reply] : []);
        $proposalReconciler = $this->proposalReconciler();
        $replyReconciler = new ReplyReconcilier(em: $this->entityManager(), replyRepository: $replies, questionnaireRepository: $questionnaires);
        for ($attempt = 0; $attempt < 2; ++$attempt) {
            $proposalReconciler->reconcile(participant: $source, contributorTarget: $target);
            $replyReconciler->reconcile(participant: $source, contributorTarget: $target);
            foreach ([$proposal, $reply] as $contribution) {
                self::assertNull($contribution->getParticipant());
                self::assertSame($target, $contribution->getAuthor());
            }
        }
        $returnSource = new Participant();
        $returnSource->addProposal(proposal: $proposal)->addReply(reply: $reply);
        $proposalReconciler->reconcile(participant: $returnSource, contributorTarget: $source);
        $replyReconciler->reconcile(participant: $returnSource, contributorTarget: $source);
        self::assertSame($source, $proposal->getContributor());
        self::assertSame($source, $reply->getParticipant());
        self::assertNull($reply->getAuthor());
        self::assertSame('Original title', $proposal->getTitle());
        self::assertSame('Original body', $proposal->getBody());
    }

    public function testParticipantMergeRotatesOnlyToken(): void
    {
        $existing = (new Participant())->setToken(token: 'old')->setEmail(email: 'existing@example.com')->setConsentPrivacyPolicy(consentPrivacyPolicy: true);
        $source = (new Participant())->setToken(token: 'new')->setEmail(email: 'source@example.com');
        $proposal = new Proposal();
        $existing->addProposal(proposal: $proposal);
        $reconciler = new ContributionsReconcilier(em: $this->createStub(EntityManagerInterface::class));
        $reconciler->updateParticipantInfos(existingParticipant: $existing, newParticipant: $source);
        $reconciler->updateParticipantInfos(existingParticipant: $existing, newParticipant: $source);
        self::assertSame('new', $existing->getToken());
        self::assertSame('existing@example.com', $existing->getEmail());
        self::assertTrue($existing->isConsentPrivacyPolicy());
        self::assertSame([$proposal], $existing->getProposals()->toArray());
    }

    private function proposalReconciler(): ProposalReconcillier
    {
        return new ProposalReconcillier(em: $this->entityManager());
    }

    private function entityManager(): EntityManagerInterface
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $filters = $this->createStub(FilterCollection::class);
        $filters->method('isEnabled')->willReturn(false);
        $em->method('getFilters')->willReturn($filters);

        return $em;
    }
}
