<?php

namespace Capco\Tests\Participant\Functional;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\MediatorParticipantStep;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ParticipantPhoneVerificationSms;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\Mutation\Participant\VerifyParticipantPhoneNumberMutation;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason HTTP mutations verify persisted identity effects, authorization and sessions with controlled SMS delivery.
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class ParticipantMutationTest extends ParticipantWebTestCase
{
    private const SEND_PARTICIPANT_EMAIL = 'mutation($input: SendParticipantEmailWorkflowInput!) { sendParticipantEmailWorkflow(input: $input) { errorCode redirectUrl } }';

    public function testAnonymousParticipantCanCheckEmailBeforeConfirmation(): void
    {
        $result = $this->graphql(query: '{
            disposable: isParticipantEmailAllowed(email: "participant@Mailinator.com")
            accepted: isParticipantEmailAllowed(email: "participant@example.net")
            blank: isParticipantEmailAllowed(email: "")
        }');

        self::assertFalse($result['disposable']);
        self::assertTrue($result['accepted']);
        self::assertFalse($result['blank']);
        self::assertEmpty($this->messages);
    }

    /**
     * @param array<string, string>                 $extraInput
     * @param array<string, array<string, ?string>> $expected
     *
     * @dataProvider participantConfirmationMutations
     */
    public function testDisposableEmailCannotStartParticipantConfirmation(string $query, string $tokenField, array $extraInput, array $expected): void
    {
        $participant = $this->participant();
        $id = $participant->getId();

        $result = $this->graphql(query: $query, variables: [
            'input' => $extraInput + [
                $tokenField => base64_encode(string: $participant->getToken()),
                'email' => 'participant@Mailinator.com',
                'redirectUrl' => 'https://capco.test',
            ],
        ]);

        $mutation = array_key_first(array: $expected);
        foreach ($expected[$mutation] as $field => $value) {
            self::assertSame($value, $result[$mutation][$field]);
        }
        self::assertEmpty($this->messages);
        $this->em->clear();
        $persisted = $this->em->find(className: Participant::class, id: $id);
        self::assertInstanceOf(Participant::class, $persisted);
        self::assertNull($persisted->getNewEmailToConfirm());
        self::assertNull($persisted->getConfirmationToken());
        self::assertNull($persisted->getNewEmailConfirmationToken());
        self::assertNull($persisted->getEmailConfirmationSentAt());
    }

    /** @return iterable<string, array{string, string, array<string, string>, array<string, array<string, ?string>>}> */
    public static function participantConfirmationMutations(): iterable
    {
        yield 'participation workflow' => [
            self::SEND_PARTICIPANT_EMAIL,
            'participantToken',
            ['emailType' => 'PARTICIPANT_CONFIRMATION_EMAIL'],
            ['sendParticipantEmailWorkflow' => ['errorCode' => 'EMAIL_THROWABLE', 'redirectUrl' => null]],
        ];

        yield 'legacy confirmation' => [
            'mutation($input: SendConfirmationEmailParticipantInput!) { sendConfirmationEmailParticipant(input: $input) { errorCode } }',
            'token',
            [],
            ['sendConfirmationEmailParticipant' => ['errorCode' => 'EMAIL_THROWABLE']],
        ];
    }

    public function testRetryUsesTheSubmittedAddressWhenADisposableAddressIsPending(): void
    {
        $participant = $this->participant();
        $id = $participant->getId();
        $email = "participant-{$id}@example.net";
        $participant->setEmail(email: $email)
            ->setNewEmailToConfirm(newEmailToConfirm: 'participant@mailinator.com')
            ->setConfirmationToken(confirmationToken: 'old-confirmation-token')
            ->setNewEmailConfirmationToken(newEmailConfirmationToken: 'old-confirmation-token')
        ;
        $this->em->flush();

        $publisher = self::getContainer()->get(id: 'swarrot.publisher');
        self::assertInstanceOf(MockObject::class, $publisher);
        $publisher->expects(self::once())
            ->method('publish')
            ->with(CapcoAppBundleMessagesTypes::PARTICIPANT_CONFIRMATION_EMAIL)
            ->willReturnCallback(function () use ($id, $email): void {
                $pendingEmail = $this->em->getConnection()->fetchOne(query: 'SELECT new_email_to_confirm FROM participant WHERE id = ?', params: [$id]);
                self::assertSame($email, $pendingEmail);
            })
        ;

        $result = $this->graphql(query: self::SEND_PARTICIPANT_EMAIL, variables: [
            'input' => [
                'participantToken' => base64_encode(string: $participant->getToken()),
                'email' => $email,
                'redirectUrl' => 'https://capco.test',
                'emailType' => 'PARTICIPANT_CONFIRMATION_EMAIL',
            ],
        ]);

        self::assertNull($result['sendParticipantEmailWorkflow']['errorCode']);
        self::assertNotEmpty($result['sendParticipantEmailWorkflow']['redirectUrl']);
        $this->em->clear();
        $persisted = $this->em->find(className: Participant::class, id: $id);
        self::assertInstanceOf(Participant::class, $persisted);
        self::assertSame($email, $persisted->getNewEmailToConfirm());
        self::assertNotNull($persisted->getNewEmailConfirmationToken());
        self::assertNotSame('old-confirmation-token', $persisted->getNewEmailConfirmationToken());
    }

    /** @dataProvider verificationErrors */
    public function testProviderVerificationErrorHasNoPersistedEffect(string $code): void
    {
        $participant = $this->participant()->setPhone(phone: '+33609988777');
        $id = $participant->getId();
        $sms = (new ParticipantPhoneVerificationSms())->setParticipant(participant: $participant)->setPending()->setCreatedAt(createdAt: new \DateTime());
        $this->em->persist($sms);
        $this->em->flush();
        $smsId = $sms->getId();
        $this->provider->expects($this->once())->method('verifySms')->with('+33609988777', '123456')->willReturn($code);
        $this->useSmsProviderFor(mutationClass: VerifyParticipantPhoneNumberMutation::class);
        $result = $this->verifyPhone(token: base64_encode(string: $participant->getToken()));
        self::assertSame($code, $result['errorCode']);
        self::assertSame('NONE', $result['reconciliationMode']);
        $this->em->clear();
        $persisted = $this->em->find(className: Participant::class, id: $id);
        self::assertFalse($persisted->isPhoneConfirmed());
        self::assertSame('+33609988777', $persisted->getPhone());
        self::assertSame(ParticipantPhoneVerificationSms::PENDING, $this->em->find(className: ParticipantPhoneVerificationSms::class, id: $smsId)->getStatus());
        $this->assertViewer(authenticated: false);
    }

    /** @return iterable<string, array{string}> */
    public static function verificationErrors(): iterable
    {
        foreach (['CODE_EXPIRED', 'CODE_NOT_VALID', 'RETRY_LIMIT_REACHED', 'SERVER_ERROR'] as $code) {
            yield $code => [$code];
        }
    }

    public function testVerifiedCodePersistsApprovalAndPhone(): void
    {
        $participant = $this->participant()->setPhone(phone: '+33609988773');
        $id = $participant->getId();
        $sms = (new ParticipantPhoneVerificationSms())->setParticipant(participant: $participant)->setPending()->setCreatedAt(createdAt: new \DateTime());
        $this->em->persist($sms);
        $this->em->flush();
        $smsId = $sms->getId();
        $this->provider->expects($this->once())->method('verifySms')->with('+33609988773', '123456')->willReturn(null);
        $this->useSmsProviderFor(mutationClass: VerifyParticipantPhoneNumberMutation::class);
        $result = $this->verifyPhone(token: base64_encode(string: $participant->getToken()));
        self::assertNull($result['errorCode']);
        self::assertSame('NONE', $result['reconciliationMode']);
        $this->em->clear();
        self::assertTrue($this->em->find(className: Participant::class, id: $id)->isPhoneConfirmed());
        self::assertSame(ParticipantPhoneVerificationSms::APPROVED, $this->em->find(className: ParticipantPhoneVerificationSms::class, id: $smsId)->getStatus());
    }

    public function testPhoneConfirmationPersistsAndRejectsReplay(): void
    {
        $participant = $this->participant();
        $id = $participant->getId();
        $token = base64_encode(string: $participant->getToken());
        $updated = $this->graphql(query: 'mutation($input: UpdateParticipantInput!) { updateParticipant(input: $input) { participant { phone } validationErrors } }', variables: ['input' => ['token' => $token, 'phone' => '+33609988776']]);
        self::assertNull($updated['updateParticipant']['validationErrors']);
        self::assertSame('+33609988776', $updated['updateParticipant']['participant']['phone']);
        $send = $this->graphql(query: 'mutation($input: SendParticipantPhoneValidationCodeInput!) { sendParticipantPhoneValidationCode(input: $input) { errorCode } }', variables: ['input' => ['token' => $token, 'phone' => '0609988776']]);
        self::assertNull($send['sendParticipantPhoneValidationCode']['errorCode']);
        // The test environment deliberately bypasses provider validation.
        $result = $this->verifyPhone(token: $token);
        self::assertNull($result['errorCode']);
        self::assertSame('NONE', $result['reconciliationMode']);
        self::assertSame(GlobalId::toGlobalId(type: 'Participant', id: $id), $result['participant']['id']);
        $this->em->clear();
        $persisted = $this->em->find(className: Participant::class, id: $id);
        self::assertTrue($persisted->isPhoneConfirmed());
        self::assertSame('+33609988776', $persisted->getPhone());
        self::assertSame('PHONE_ALREADY_CONFIRMED', $this->verifyPhone(token: $token)['errorCode']);
        $sendAgain = $this->graphql(query: 'mutation($input: SendParticipantPhoneValidationCodeInput!) { sendParticipantPhoneValidationCode(input: $input) { errorCode } }', variables: ['input' => ['token' => $token, 'phone' => '+33609988776']]);
        self::assertSame('PHONE_ALREADY_CONFIRMED', $sendAgain['sendParticipantPhoneValidationCode']['errorCode']);
        $this->em->clear();
        $persisted = $this->em->find(className: Participant::class, id: $id);
        self::assertInstanceOf(Participant::class, $persisted);
        self::assertTrue($persisted->isPhoneConfirmed());
        self::assertSame('+33609988776', $persisted->getPhone());
        self::assertCount(0, $this->em->getRepository(ParticipantPhoneVerificationSms::class)->findBy(criteria: ['participant' => $persisted]));
    }

    public function testSmsRetryLimitReturnsExplicitCodeWithoutCreatingAnotherSms(): void
    {
        $participant = $this->participant();
        for ($i = 0; $i < 2; ++$i) {
            $sms = (new ParticipantPhoneVerificationSms())->setParticipant(participant: $participant)->setPending()->setCreatedAt(createdAt: new \DateTime());
            $this->em->persist($sms);
        }
        $this->em->flush();
        $result = $this->graphql(query: 'mutation($input: SendParticipantPhoneValidationCodeInput!) { sendParticipantPhoneValidationCode(input: $input) { errorCode } }', variables: ['input' => ['token' => base64_encode(string: $participant->getToken()), 'phone' => '+33609988776']]);
        self::assertSame('RETRY_LIMIT_REACHED', $result['sendParticipantPhoneValidationCode']['errorCode']);
        $id = $participant->getId();
        $this->em->clear();
        $persisted = $this->em->find(className: Participant::class, id: $id);
        self::assertCount(2, $this->em->getRepository(ParticipantPhoneVerificationSms::class)->findBy(criteria: ['participant' => $persisted]));
        self::assertFalse($persisted->isPhoneConfirmed());
    }

    public function testUnknownPhoneTokenIsGraphqlErrorWithoutCreatingParticipant(): void
    {
        $repository = $this->em->getRepository(Participant::class);
        $count = $repository->count(criteria: []);
        $result = $this->graphResponse(query: 'mutation($input: VerifyParticipantPhoneNumberInput!) { verifyParticipantPhoneNumber(input: $input) { errorCode } }', variables: ['input' => ['token' => base64_encode(string: 'missing'), 'code' => '123456']]);
        self::assertNotEmpty($result['errors']);
        self::assertSame(['verifyParticipantPhoneNumber'], $result['errors'][0]['path']);
        self::assertSame('Participant not found.', $result['errors'][0]['message']);
        self::assertSame($count, $repository->count(criteria: []));
    }

    public function testConfirmedPhoneAuthenticatesExistingUser(): void
    {
        $user = $this->account();
        $user->setPhone(phone: '+33609988775')->setPhoneConfirmed(phoneConfirmed: true);
        $participant = $this->participant()->setPhone(phone: '+33609988775');
        $this->em->flush();
        $result = $this->verifyPhone(token: base64_encode(string: $participant->getToken()));
        self::assertSame('USER_AUTHENTICATED', $result['reconciliationMode']);
        self::assertNull($result['errorCode']);
        self::assertNull($result['participant']);
        $viewer = $this->graphql(query: '{ viewer { id } }');
        self::assertSame(GlobalId::toGlobalId(type: 'User', id: $user->getId()), $viewer['viewer']['id']);
    }

    public function testMatchingParticipantRotatesTokenAndKeepsTargetConsent(): void
    {
        $target = $this->participant()->setPhone(phone: '+33609988774')->setPhoneConfirmed(phoneConfirmed: true)->setConsentPrivacyPolicy(consentPrivacyPolicy: true);
        $oldToken = $target->getToken();
        $source = $this->participant()->setPhone(phone: '+33609988774');
        $sourceId = $source->getId();
        $targetId = $target->getId();
        $newToken = $source->getToken();
        $sms = (new ParticipantPhoneVerificationSms())->setParticipant(participant: $source)->setPending()->setCreatedAt(createdAt: new \DateTime());
        $this->em->persist($sms);
        $this->em->flush();
        $smsId = $sms->getId();
        $result = $this->verifyPhone(token: base64_encode(string: $newToken));
        self::assertSame('PARTICIPANT_MERGED', $result['reconciliationMode']);
        self::assertNull($result['errorCode']);
        self::assertSame(GlobalId::toGlobalId(type: 'Participant', id: $targetId), $result['participant']['id']);
        $this->em->clear();
        self::assertNull($this->em->find(className: Participant::class, id: $sourceId));
        $persisted = $this->em->find(className: Participant::class, id: $targetId);
        self::assertSame($newToken, $persisted->getToken());
        self::assertTrue($persisted->isConsentPrivacyPolicy());
        $transferredSms = $this->em->find(className: ParticipantPhoneVerificationSms::class, id: $smsId);
        self::assertSame($targetId, $transferredSms->getParticipant()->getId());
        self::assertSame(ParticipantPhoneVerificationSms::PENDING, $transferredSms->getStatus());
        self::assertNull($this->em->getRepository(Participant::class)->findOneBy(criteria: ['token' => $oldToken]));
        self::assertSame('PHONE_ALREADY_CONFIRMED', $this->verifyPhone(token: base64_encode(string: $newToken))['errorCode']);
        $this->assertViewer(authenticated: false);
    }

    public function testCharacterizationGapPhoneMergeDeletesReplyOnClosedStep(): void
    {
        $target = $this->participant()->setPhone(phone: '+33609988772')->setPhoneConfirmed(phoneConfirmed: true);
        $source = $this->participant()->setPhone(phone: '+33609988772');
        $step = $this->em->getRepository(QuestionnaireStep::class)->find(id: 'questionnairestep1');
        self::assertInstanceOf(QuestionnaireStep::class, $step);
        $step->setTimeless(timeless: false)->setStartAt(startAt: new \DateTime(datetime: '2020-01-01'))->setEndAt(endAt: new \DateTime(datetime: '2020-01-02'));
        $reply = (new Reply())->setQuestionnaire(questionnaire: $step->getQuestionnaire());
        $source->addReply(reply: $reply);
        $this->em->persist($reply);
        $this->em->flush();
        $replyId = $reply->getId();
        $result = $this->verifyPhone(token: base64_encode(string: $source->getToken()));
        self::assertSame('PARTICIPANT_MERGED', $result['reconciliationMode']);
        self::assertNull($result['errorCode']);
        $this->em->clear();
        // Reconciliation skips closed steps, but removing the source cascades to its replies.
        self::assertNull($this->em->find(className: Reply::class, id: $replyId));
        self::assertInstanceOf(Participant::class, $this->em->find(className: Participant::class, id: $target->getId()));
    }

    /** @dataProvider deletionAccess */
    public function testDeletionAuthorizationAndPersistedOutcome(string $identity, bool $linked, bool $allowed): void
    {
        $owner = $this->account();
        $participant = $this->participant();
        $neighbor = $this->participant()->setPhone(phone: '+33609988767');
        $neighborId = $neighbor->getId();
        $participantId = $participant->getId();
        $token = base64_encode(string: $participant->getToken());
        $step = $this->em->getRepository(SelectionStep::class)->find(id: 'selectionstep1');
        self::assertInstanceOf(SelectionStep::class, $step);
        $mediator = (new Mediator())->setUser(user: $owner)->setStep(step: $step);
        $this->em->persist($mediator);
        if ($linked) {
            $link = (new MediatorParticipantStep())->setMediator(mediator: $mediator)->setParticipant(participant: $participant)->setStep(step: $step);
            $this->em->persist($link);
        }
        $this->em->flush();
        if ('anonymous' !== $identity) {
            $this->login(email: 'owner' === $identity ? $owner->getEmail() : $this->account()->getEmail());
        }
        $result = $this->graphResponse(query: 'mutation($input: DeleteParticipantInput!) { deleteParticipant(input: $input) { deletedParticipantId } }', variables: ['input' => ['participantToken' => $token, 'mediatorId' => GlobalId::toGlobalId(type: 'Mediator', id: $mediator->getId())]]);
        $this->em->clear();
        self::assertSame('+33609988767', $this->em->find(className: Participant::class, id: $neighborId)->getPhone());
        if ($allowed) {
            self::assertArrayNotHasKey('errors', $result);
            self::assertSame(GlobalId::toGlobalId(type: 'Participant', id: $participantId), $result['data']['deleteParticipant']['deletedParticipantId']);
            self::assertNull($this->em->find(className: Participant::class, id: $participantId));
            self::assertCount(0, $this->em->getRepository(MediatorParticipantStep::class)->findBy(criteria: ['participant' => $participantId]));
            $replay = $this->graphResponse(query: 'mutation($input: DeleteParticipantInput!) { deleteParticipant(input: $input) { deletedParticipantId } }', variables: ['input' => ['participantToken' => $token, 'mediatorId' => GlobalId::toGlobalId(type: 'Mediator', id: $mediator->getId())]]);
            self::assertNotEmpty($replay['errors']);
            self::assertSame('Participant not found.', $replay['errors'][0]['message']);
        } else {
            $errors = $result['errors'] ?? $result['extensions']['warnings'] ?? [];
            self::assertNotEmpty($errors);
            self::assertSame(['deleteParticipant'], $errors[0]['path']);
            // Anonymous access currently causes a type error before authorization can refuse it.
            self::assertSame('anonymous' === $identity ? 'Internal server Error' : 'Access denied to this field.', $errors[0]['message']);
            self::assertNull($result['data']['deleteParticipant'] ?? null);
            $retained = $this->em->find(className: Participant::class, id: $participantId);
            self::assertInstanceOf(Participant::class, $retained);
            self::assertSame($token, base64_encode(string: $retained->getToken()));
            self::assertCount($linked ? 1 : 0, $this->em->getRepository(MediatorParticipantStep::class)->findBy(criteria: ['participant' => $retained]));
        }
    }

    /** @return iterable<string, array{string, bool, bool}> */
    public static function deletionAccess(): iterable
    {
        yield 'linked owner' => ['owner', true, true];

        yield 'unlinked owner' => ['owner', false, false];

        yield 'other user' => ['other', true, false];

        yield 'CharacterizationGap anonymous' => ['anonymous', true, false];
    }

    private function participant(): Participant
    {
        $participant = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 24)));
        $this->em->persist($participant);
        $this->em->flush();

        return $participant;
    }

    /** @return array<string, mixed> */
    private function verifyPhone(string $token): array
    {
        return $this->graphql(query: 'mutation($input: VerifyParticipantPhoneNumberInput!) { verifyParticipantPhoneNumber(input: $input) { errorCode reconciliationMode participant { id } } }', variables: ['input' => ['token' => $token, 'code' => '123456']])['verifyParticipantPhoneNumber'];
    }
}
