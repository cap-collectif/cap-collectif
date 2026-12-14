<?php

namespace Capco\Tests\Participant\Functional;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason HTTP login and phone reconciliation verify reloaded contributions and answers with SQL isolation.
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class ContributionReconciliationTest extends ParticipantWebTestCase
{
    /** @dataProvider transfers */
    public function testReconciliationKeepsAssociatedContent(bool $toUser, bool $matching, bool $closed): void
    {
        $email = $this->uniqueEmail();
        $source = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 24)))->setEmail(email: $email)->setPhone(phone: '+33609988771');
        $targetEmail = $matching ? $email : $this->uniqueEmail();
        $target = $toUser ? $this->account(email: $targetEmail) : (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 24)))->setEmail(email: $targetEmail);
        $target->setPhone(phone: '+33609988771')->setPhoneConfirmed(phoneConfirmed: true);
        $this->em->persist($source);
        $this->em->persist($target);
        $collect = $this->em->getRepository(CollectStep::class)->find(id: 'collectstep1');
        $questionnaireStep = $this->em->getRepository(QuestionnaireStep::class)->find(id: 'questionnairestep1');
        self::assertInstanceOf(CollectStep::class, $collect);
        self::assertInstanceOf(QuestionnaireStep::class, $questionnaireStep);
        $this->configure(step: $collect, closed: $closed);
        $this->configure(step: $questionnaireStep, closed: $closed);
        $questionnaire = $questionnaireStep->getQuestionnaire();
        self::assertNotNull($questionnaire);
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $proposal = (new Proposal())->setTitle(title: 'Retained proposal')->setBody(body: 'Retained body')->setProposalForm(proposalForm: $collect->getProposalForm());
        $source->addProposal(proposal: $proposal);
        $reply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire);
        $source->addReply(reply: $reply);
        $question = $this->em->getRepository(AbstractQuestion::class)->find(id: 2);
        self::assertInstanceOf(AbstractQuestion::class, $question);
        $response = (new ValueResponse())->setQuestion(question: $question)->setValue('Retained answer');
        $reply->addResponse(response: $response);
        $this->em->persist($proposal);
        $this->em->persist($reply);
        $this->em->persist($response);
        $this->em->flush();
        $proposalId = $proposal->getId();
        $replyId = $reply->getId();
        $responseId = $response->getId();
        $sourceId = $source->getId();
        $targetId = $target->getId();
        if ($toUser) {
            $this->participationCookies(participant: $source);
            $this->login(email: $targetEmail);
            $this->logout();
            $this->participationCookies(participant: $source);
            $this->login(email: $targetEmail);
        } else {
            $result = $this->confirmPhone(participant: $source);
            self::assertNull($result['errorCode']);
            self::assertSame('PARTICIPANT_MERGED', $result['reconciliationMode']);
        }
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposalId);
        $reply = $this->em->find(className: Reply::class, id: $replyId);
        $response = $this->em->find(className: ValueResponse::class, id: $responseId);
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertInstanceOf(Reply::class, $reply);
        self::assertInstanceOf(ValueResponse::class, $response);
        self::assertSame('Retained proposal', $proposal->getTitle());
        self::assertSame('Retained body', $proposal->getBody());
        self::assertSame('Retained answer', $response->getValue());
        self::assertSame($replyId, $response->getReply()->getId());
        $transferred = $matching && !$closed;
        foreach ([$proposal, $reply] as $contribution) {
            if ($transferred && $toUser) {
                self::assertNull($contribution->getParticipant());
                self::assertSame($targetId, $contribution->getAuthor()->getId());
            } else {
                self::assertSame($transferred ? $targetId : $sourceId, $contribution->getParticipant()->getId());
            }
        }
    }

    /** @return iterable<string, array{bool, bool, bool}> */
    public static function transfers(): iterable
    {
        foreach ([true, false] as $toUser) {
            yield ($toUser ? 'user' : 'participant') . ': matching email' => [$toUser, true, false];
            if ($toUser) {
                yield 'user: conflict' => [true, false, false];

                yield 'user: closed' => [true, true, true];
            }
        }
    }

    private function configure(AbstractStep $step, bool $closed): void
    {
        $step->setTimeless(false);
        $step->setStartAt(startAt: new \DateTime(datetime: '2020-01-01'))->setEndAt(endAt: $closed ? new \DateTime(datetime: '2020-01-02') : null);
        foreach ($step->getRequirements()->toArray() as $requirement) {
            $step->removeRequirement(requirement: $requirement);
        }
        $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::EMAIL_VERIFIED)->setPosition(position: 0));
    }
}
