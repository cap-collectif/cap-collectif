<?php

namespace Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\AppBundle\Form\DebateOpinionType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\DebateOpinionVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UpdateDebateOpinionMutation implements MutationInterface
{
    use MutationTrait;

    final public const UNKNOWN_DEBATE_OPINION = 'UNKNOWN_DEBATE_OPINION';
    final public const INVALID_FORM = 'INVALID_FORM';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {}

    public function __invoke(Arg $input): array
    {
        $this->formatInput(input: $input);
        $debateOpinionId = $input->offsetGet(offset: 'debateOpinionId');
        $debateOpinion = $this->globalIdResolver->resolve(uuidOrGlobalId: $debateOpinionId, userOrAnon: null);

        if (!$debateOpinion) {
            $this->logger->error(message: 'Unknown argument `debateOpinionId`.', context: ['id' => $debateOpinionId]);

            return $this->generateErrorPayload(errorCode: self::UNKNOWN_DEBATE_OPINION);
        }

        $values = $input->getArrayCopy();
        unset($values['debateOpinionId']);

        $form = $this->formFactory->create(type: DebateOpinionType::class, data: $debateOpinion);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: 'Invalid `DebateOpinionType` form data.', context: [
                'errors' => GraphQLException::getPlainErrors(form: $form),
            ]);

            return $this->generateErrorPayload(errorCode: self::INVALID_FORM);
        }

        $this->em->flush();

        return $this->generateSuccessFulPayload(debateOpinion: $debateOpinion);
    }

    public function isGranted(string $debateOpinionId, User $viewer): bool
    {
        $debateOpinion = $this->globalIdResolver->resolve(uuidOrGlobalId: $debateOpinionId, userOrAnon: $viewer);
        if (!$debateOpinion) {
            return false;
        }

        return $this->authorizationChecker->isGranted(DebateOpinionVoter::EDIT, $debateOpinion);
    }

    /**
     * @return array{debateOpinion: DebateOpinion, errorCode: null}
     */
    private function generateSuccessFulPayload(DebateOpinion $debateOpinion): array
    {
        return ['debateOpinion' => $debateOpinion, 'errorCode' => null];
    }

    /**
     * @return array{debateOpinion: null, errorCode: string}
     */
    private function generateErrorPayload(string $errorCode): array
    {
        return ['debateOpinion' => null, 'errorCode' => $errorCode];
    }
}
