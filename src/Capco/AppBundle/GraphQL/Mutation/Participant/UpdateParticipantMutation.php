<?php

namespace Capco\AppBundle\GraphQL\Mutation\Participant;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Form\ParticipantType;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Traits\FormValidationErrorsTraits;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateParticipantMutation implements MutationInterface
{
    use FormValidationErrorsTraits;
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private FormFactoryInterface $formFactory,
        private ParticipantHelper $participantHelper
    ) {}

    /**
     * @return array{participant: null|Capco\AppBundle\Entity\Participant, validationErrors: false|non-empty-string}
     */
    public function __invoke(Argument $input, ?\ArrayObject $context = null): array
    {
        $this->formatInput(input: $input);
        $data = $input->getArrayCopy();
        $token = $input->offsetGet(offset: 'token');
        unset($data['token']);

        $participant = $this->participantHelper->getParticipantByToken(token: $token);
        $context?->offsetSet(key: ParticipantResolver::CONTEXT_PARTICIPANT_ID, value: $participant->getId());
        $form = $this->formFactory->create(type: ParticipantType::class, data: $participant);

        if ($input->offsetGet(offset: 'phone')) {
            $participant->setPhoneConfirmed(phoneConfirmed: false);
        }

        $form->submit(submittedData: $data, clearMissing: false);

        $validationErrors = $this->getFormValidationErrors(form: $form);

        if (!empty($validationErrors)) {
            return ['participant' => $participant, 'validationErrors' => json_encode(value: $validationErrors)];
        }

        $this->em->flush();

        return ['participant' => $participant, 'validationErrors' => null];
    }
}
