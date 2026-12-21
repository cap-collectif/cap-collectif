<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Form\ReplyAnonymousType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\ResponsesFormatter;
use Capco\AppBundle\Notifier\QuestionnaireReplyNotifier;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\AppBundle\Service\ParticipantAuthentication;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ReplyCounterIndexer;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;

class AddAnonymousReplyMutation extends ReplyMutation implements MutationInterface
{
    use MutationTrait;

    final public const INVALID_FORM = 'INVALID_FORM';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly ResponsesFormatter $responsesFormatter,
        private readonly LoggerInterface $logger,
        private readonly RequestGuesserInterface $requestGuesser,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly Publisher $publisher,
        private readonly ReplyCounterIndexer $replyCounterIndexer,
        private readonly ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver,
        private readonly ParticipantHelper $participantHelper,
        private readonly ParticipantAuthentication $participantAuthentication,
        private readonly ReplyRepository $replyRepository,
        ValidatePhoneReusabilityMutation $validatePhoneReusabilityMutation
    ) {
        parent::__construct(validatePhoneReusabilityMutation: $validatePhoneReusabilityMutation);
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, ?\ArrayObject $context = null): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();

        /** @var Questionnaire $questionnaire */
        $questionnaire = $this->globalIdResolver->resolve(uuidOrGlobalId: $values['questionnaireId'], userOrAnon: null);
        unset($values['questionnaireId']);

        $step = $questionnaire->getStep();

        $replyAnonymous = (new Reply())
            ->setQuestionnaire(questionnaire: $questionnaire)
            ->setNavigator(navigator: $this->requestGuesser->getUserAgent())
            ->setIpAddress(ipAddress: $this->requestGuesser->getClientIp())
            ->setPublishedAt(publishedAt: new \DateTime(datetime: 'now'))
        ;

        $values['responses'] = $this->responsesFormatter->format(responses: $values['responses']);

        $form = $this->formFactory->create(type: ReplyAnonymousType::class, data: $replyAnonymous);
        $form->submit(submittedData: $values, clearMissing: false);

        $participant = $this->participantAuthentication->getParticipant() ?? $this->participantHelper->getOrCreateParticipant();
        $participantToken = $participant->getToken();

        $isParticipantMeetingRequirements = $this->participantIsMeetingRequirementsResolver->__invoke(participant: $participant, args: new Argument(rawArguments: ['stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $step->getId()),
        ]));
        if (!$isParticipantMeetingRequirements) {
            $replyAnonymous->setMissingRequirementsStatus();
        } else {
            $replyAnonymous->setCompletedStatus();
        }

        $participant->addReply(reply: $replyAnonymous);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . $form->getErrors(deep: true, flatten: false));

            return [
                'questionnaire' => $questionnaire,
                'reply' => null,
                'token' => null,
                'errorCode' => self::INVALID_FORM,
                'shouldTriggerConsentInternalCommunication' => false,
            ];
        }

        $this->em->persist($replyAnonymous);
        $this->em->flush();

        if (!$this->canReusePhone(reply: $replyAnonymous, participantToken: $participantToken)) {
            return [
                'errorCode' => ValidatePhoneReusabilityMutation::PHONE_ALREADY_USED,
                'shouldTriggerConsentInternalCommunication' => false,
            ];
        }

        if ($isParticipantMeetingRequirements) {
            $participant->recordValidatedParticipation();
            $this->em->flush();
        }

        $this->replyCounterIndexer->syncIndex(reply: $replyAnonymous);

        if ($questionnaire->isNotifyResponseCreate() || $replyAnonymous->getParticipantEmail()) {
            $this->publisher->publish(
                messageType: 'questionnaire.reply',
                message: new Message(
                    body: json_encode(value: [
                        'replyId' => $replyAnonymous->getId(),
                        'state' => QuestionnaireReplyNotifier::QUESTIONNAIRE_REPLY_CREATE_STATE,
                    ])
                )
            );
        }

        $shouldTriggerConsentInternalCommunication = $this->getShouldTriggerConsentInternalCommunication(questionnaire: $questionnaire, participant: $participant);

        return [
            'questionnaire' => $questionnaire,
            'reply' => $replyAnonymous,
            'participantToken' => $participantToken,
            'errorCode' => null,
            'shouldTriggerConsentInternalCommunication' => $shouldTriggerConsentInternalCommunication,
        ];
    }

    private function getShouldTriggerConsentInternalCommunication(Questionnaire $questionnaire, Participant $participant): bool
    {
        $repliesCount = $this->replyRepository->count(criteria: ['questionnaire' => $questionnaire, 'participant' => $participant]);
        $consentInternalCommunication = $participant->isConsentInternalCommunication();

        return !$consentInternalCommunication && 1 === $repliesCount;
    }
}
