<?php

namespace Capco\AppBundle\GraphQL\Resolver\Participant;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class ParticipantResolver implements QueryInterface
{
    public const CONTEXT_PARTICIPANT_ID = 'personal_data_participant_id';

    public function __construct(
        private readonly ParticipantHelper $participantHelper
    ) {}

    public function __invoke(Argument $args, ?\ArrayObject $context = null): ?Participant
    {
        $token = $args->offsetGet(offset: 'token');

        if (!$token) {
            return null;
        }

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $token);
            $context?->offsetSet(key: self::CONTEXT_PARTICIPANT_ID, value: $participant->getId());

            return $participant;
        } catch (ParticipantNotFoundException) {
            return null;
        } catch (\Exception $e) {
            throw new UserError(message: $e->getMessage());
        }
    }

    public function canAccessPersonalData(
        Participant $participant,
        ?User $viewer,
        ?\ArrayObject $context = null
    ): bool {
        if (
            ($context
                && $context->offsetExists(key: 'disable_acl')
                && true === $context->offsetGet(key: 'disable_acl'))
            || ($viewer && ($viewer->hasBackOfficeAccess() || $viewer->isMediator()))
        ) {
            return true;
        }

        return $context
            && $context->offsetExists(key: self::CONTEXT_PARTICIPANT_ID)
            && $context->offsetGet(key: self::CONTEXT_PARTICIPANT_ID) === $participant->getId();
    }
}
