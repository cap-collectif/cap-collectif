<?php

declare(strict_types=1);

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\Tests\Participant\Functional\ParticipantWebTestCase;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises validation over GraphQL HTTP and checks persisted completion, publication and ownership.
 * SQL changes are rolled back; search and message delivery are isolated by the shared web-test boundary.
 */
final class ValidateContributionMutationTest extends ParticipantWebTestCase
{
    private const MUTATION = <<<'GRAPHQL'
        mutation ($input: ValidateContributionInput!) {
            validateContribution(input: $input) { redirectUrl }
        }
        GRAPHQL;

    /** @dataProvider missingCredentials */
    public function testRejectsMissingCredentialsWithoutPublishingTheReply(?string $token, string $error): void
    {
        [$reply] = $this->pendingReply(author: $this->participant());
        $before = $this->replyState(id: $reply->getId());

        $response = $this->graphResponse(query: self::MUTATION, variables: ['input' => [
            'contributionId' => GlobalId::toGlobalId(type: 'Reply', id: $reply->getId()),
            'token' => $token,
        ]]);

        $this->assertValidationError(response: $response, message: $error);
        self::assertSame($before, $this->replyState(id: $reply->getId()));
    }

    /** @return iterable<string, array{?string, string}> */
    public static function missingCredentials(): iterable
    {
        yield 'no session or token' => [null, 'You must be logged in or send a participant token'];

        yield 'unknown participant token' => [base64_encode(string: 'unknown-participant'), 'You must be logged in or send a valid participant token'];
    }

    /** @dataProvider replyScenarios */
    public function testValidatesOnlyAnAuthorsEligibleReply(bool $withAccount, string $condition, ?string $error): void
    {
        $author = $withAccount ? $this->account() : $this->participant();
        $author->setFirstname(firstname: 'Camille');
        [$reply, $step] = $this->pendingReply(author: $author);
        [$neighbour] = $this->pendingReply(author: $this->participant());
        $neighbourBefore = $this->replyState(id: $neighbour->getId());
        $actor = $author;

        if ('other-author' === $condition) {
            $actor = $withAccount ? $this->account() : $this->participant();
            if ($actor instanceof User) {
                // An administrator may read the reply, but cannot validate it on its author's behalf.
                $actor->addRole(role: 'ROLE_ADMIN');
            }
        } elseif ('missing-firstname' === $condition) {
            $author->setFirstname(firstname: null);
            $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::FIRSTNAME)->setPosition(position: 0));
        } elseif ('closed' === $condition) {
            $step->setEndAt(endAt: new \DateTime(datetime: '2001-01-01'));
        }
        $this->em->flush();
        $before = $this->replyState(id: $reply->getId());
        $input = $this->validationInput(type: 'Reply', id: $reply->getId(), actor: $actor);
        self::assertSame(ContributionCompletionStatus::MISSING_REQUIREMENTS, $before['completion_status']);
        self::assertSame(0, (int) $before['published']);
        self::assertNull($before['publishedAt']);

        $response = $this->graphResponse(query: self::MUTATION, variables: ['input' => $input]);

        if (null !== $error) {
            $this->assertValidationError(response: $response, message: $error);
            self::assertSame($before, $this->replyState(id: $reply->getId()));
        } else {
            self::assertArrayNotHasKey('errors', $response);
            $redirectPath = parse_url(url: (string) $response['data']['validateContribution']['redirectUrl'], component: \PHP_URL_PATH);
            self::assertIsString($redirectPath);
            self::assertStringEndsWith(
                '/project/' . $step->getProject()->getSlug() . '/questionnaire/' . $step->getSlug(),
                $redirectPath
            );
            $after = $this->replyState(id: $reply->getId());
            self::assertSame(ContributionCompletionStatus::COMPLETED, $after['completion_status']);
            self::assertNotNull($after['publishedAt']);
            self::assertSame(1, (int) $after['published']);
            self::assertSame($before['author_id'], $after['author_id']);
            self::assertSame($before['participant_id'], $after['participant_id']);
        }
        self::assertSame($neighbourBefore, $this->replyState(id: $neighbour->getId()));
    }

    /** @return iterable<string, array{bool, string, ?string}> */
    public static function replyScenarios(): iterable
    {
        foreach ([false, true] as $withAccount) {
            $identity = $withAccount ? 'account' : 'participant';

            yield "{$identity} completes own reply" => [$withAccount, 'eligible', null];

            yield "{$identity} cannot complete another authors reply" => [$withAccount, 'other-author', $withAccount ? 'Given viewer is not the author of the contribution' : 'Given participant is not the author of the contribution'];

            yield "{$identity} must meet requirements" => [$withAccount, 'missing-firstname', $withAccount ? 'Viewer does not meet requirements' : 'Participant does not meet requirements'];

            yield "{$identity} cannot complete a closed step" => [$withAccount, 'closed', 'Step closed'];
        }
    }

    public function testRejectsAnUnknownContributionWithoutChangingAnExistingReply(): void
    {
        $author = $this->account();
        [$reply] = $this->pendingReply(author: $author);
        $before = $this->replyState(id: $reply->getId());
        $input = $this->validationInput(type: 'Reply', id: 'missing-contribution', actor: $author);

        $response = $this->graphResponse(query: self::MUTATION, variables: ['input' => $input]);

        $this->assertValidationError(response: $response, message: 'Contribution with ID ' . $input['contributionId'] . ' not found.');
        self::assertSame($before, $this->replyState(id: $reply->getId()));
    }

    /** @dataProvider vocalScenarios */
    public function testValidatesVocalContributionsOnlyWhenEnabled(bool $withAccount, bool $enabled): void
    {
        $this->setFeatureFlags(overrides: ['vocal_contribution' => $enabled]);
        $author = $withAccount ? $this->account() : $this->participant();
        $proposal = $this->em->find(className: Proposal::class, id: 'proposal2');
        $step = $proposal->getStep();
        foreach ($this->em->getRepository(CollectStep::class)->findBy(criteria: ['isVocalContributionEnabled' => true]) as $vocalStep) {
            $vocalStep->setIsVocalContributionEnabled(false);
        }
        $step->setIsVocalContributionEnabled(isVocalContributionEnabled: true);
        $step->setIsEnabled(isEnabled: true);
        $step->setStartAt(startAt: new \DateTime(datetime: '2000-01-01'));
        $step->setEndAt(endAt: new \DateTime(datetime: '2099-12-31'));
        $step->getRequirements()->clear();
        $step->getProject()->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_PUBLIC);
        // Validation only needs persisted media metadata; no audio file is uploaded in this scenario.
        $media = $this->em->find(className: Media::class, id: 'media12');
        $media->setContext(context: Media::VOCAL_CONTRIBUTION_CONTEXT);
        $vocal = (new VocalContribution())->setMedia(media: $media)->setContributor(contributor: $author);
        $this->em->persist($vocal);
        $this->em->flush();
        $input = $this->validationInput(type: 'VocalContribution', id: $vocal->getId(), actor: $author);
        $before = $this->vocalState(id: $vocal->getId());

        $response = $this->graphResponse(query: self::MUTATION, variables: ['input' => $input]);

        if ($enabled) {
            self::assertArrayNotHasKey('errors', $response);
            self::assertSame('/', $response['data']['validateContribution']['redirectUrl']);
            self::assertSame(array_replace($before, ['completion_status' => ContributionCompletionStatus::COMPLETED]), $this->vocalState(id: $vocal->getId()));
        } else {
            $this->assertValidationError(response: $response, message: 'Vocal contributions feature is disabled.');
            self::assertSame($before, $this->vocalState(id: $vocal->getId()));
        }
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function vocalScenarios(): iterable
    {
        yield 'anonymous vocal contribution' => [false, true];

        yield 'account vocal contribution' => [true, true];

        yield 'feature disabled' => [true, false];
    }

    /** @return array{Reply, QuestionnaireStep} */
    private function pendingReply(Participant|User $author): array
    {
        // This questionnaire accepts both participants and accounts on a public project.
        $questionnaire = $this->em->find(className: Questionnaire::class, id: 'questionnaireAnonymous');
        $step = $questionnaire->getStep();
        $step->setIsEnabled(isEnabled: true);
        $step->setStartAt(startAt: new \DateTime(datetime: '2000-01-01'));
        $step->setEndAt(endAt: new \DateTime(datetime: '2099-12-31'));
        $step->getRequirements()->clear();
        $step->getProject()->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_PUBLIC);
        $reply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire)->setMissingRequirementsStatus();
        if ($author instanceof User) {
            $reply->setAuthor(author: $author);
        } else {
            $reply->setParticipant(participant: $author);
        }
        $this->em->persist($reply);
        $this->em->flush();

        return [$reply, $step];
    }

    private function participant(): Participant
    {
        $participant = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 32)))->setEmail(email: $this->uniqueEmail())->setConfirmationToken(confirmationToken: null);
        $this->em->persist($participant);
        $this->em->flush();

        return $participant;
    }

    /** @return array{contributionId: string, token?: string} */
    private function validationInput(string $type, string $id, Participant|User $actor): array
    {
        $input = ['contributionId' => GlobalId::toGlobalId(type: $type, id: $id)];
        if ($actor instanceof User) {
            $this->browser->loginUser(user: $actor, firewallContext: 'main');
        } else {
            $input['token'] = base64_encode(string: $actor->getToken());
        }

        return $input;
    }

    /** @param array<string, mixed> $response */
    private function assertValidationError(array $response, string $message): void
    {
        self::assertCount(1, $response['errors']);
        self::assertSame($message, $response['errors'][0]['message']);
        self::assertSame(['validateContribution'], $response['errors'][0]['path']);
        self::assertNull($response['data']['validateContribution']);
    }

    /** @return array<string, mixed> */
    private function replyState(string $id): array
    {
        $state = $this->em->getConnection()->fetchAssociative(query: 'SELECT completion_status, published, publishedAt, author_id, participant_id FROM reply WHERE id = ?', params: [$id]);
        self::assertIsArray($state);

        return $state;
    }

    /** @return array<string, mixed> */
    private function vocalState(string $id): array
    {
        $state = $this->em->getConnection()->fetchAssociative(query: 'SELECT completion_status, media_id, user_id, participant_id FROM vocal_contribution WHERE id = ?', params: [$id]);
        self::assertIsArray($state);

        return $state;
    }
}
