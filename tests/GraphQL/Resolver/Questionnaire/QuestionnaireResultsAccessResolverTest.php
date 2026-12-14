<?php

namespace Capco\Tests\GraphQL\Resolver\Questionnaire;

use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalViewerIsAnEvaluerResolver;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\Repository\QuestionnaireRepository;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\AppBundle\Service\CapcoAnonReplyDecoder;
use Capco\AppBundle\Service\ParticipantAccessResolver;
use Capco\AppBundle\Service\ParticipantAuthentication;
use Capco\UserBundle\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises fail-closed identity checks and missing credentials using real domain objects.
 */
class QuestionnaireResultsAccessResolverTest extends TestCase
{
    public function testMissingIdentitiesNeverGrantReplyAccess(): void
    {
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn(false);
        $access = new QuestionnaireResultsAccessResolver(
            authorizationChecker: $authorizationChecker,
            participantAccessResolver: $this->createMock(ParticipantAccessResolver::class),
            requestStack: new RequestStack(),
            questionnaireRepository: $this->createMock(QuestionnaireRepository::class),
            replyRepository: $this->createMock(ReplyRepository::class),
            cookieDecoder: new CapcoAnonReplyDecoder(),
            participantAuthentication: $this->createMock(ParticipantAuthentication::class),
            legacyAnalystAccess: $this->createMock(ProposalViewerIsAnEvaluerResolver::class)
        );
        $orphan = new Reply();
        self::assertFalse($access->canViewReply(reply: $orphan));
        $questionnaire = new Questionnaire();
        $reply = (new Reply())->setId(id: 'created')->setQuestionnaire(questionnaire: $questionnaire);
        $other = (new Reply())->setId(id: 'other')->setQuestionnaire(questionnaire: $questionnaire);
        self::assertFalse($access->canViewReply(reply: $reply));
        self::assertFalse($access->canViewReply(reply: $reply, viewer: new User()));
        $response = (new ValueResponse())->setReply(reply: $reply);
        self::assertFalse($access->canViewResponse(response: $response));

        $context = new \ArrayObject();
        self::assertFalse($access->canViewReply(reply: $reply, viewer: null, context: $context));
        self::assertFalse($access->canViewReply(reply: $other, viewer: null, context: $context));
        self::assertFalse($access->canViewReply(reply: $reply, viewer: null, context: new \ArrayObject()));
        self::assertTrue($access->canViewReply(reply: $other, viewer: null, context: new \ArrayObject(array: ['disable_acl' => true])));
        self::assertFalse($access->canViewResponse(response: new ValueResponse()));
    }
}
