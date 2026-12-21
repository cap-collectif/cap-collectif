<?php

namespace Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousVote;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Capco\AppBundle\Validator\Constraints\CaptchaConstraint;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\DBAL\Driver\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AddDebateAnonymousVoteMutation implements MutationInterface
{
    use MutationTrait;

    final public const UNKNOWN_DEBATE = 'UNKNOWN_DEBATE';
    final public const CLOSED_DEBATE = 'CLOSED_DEBATE';
    final public const INVALID_CAPTCHA = 'INVALID_CAPTCHA';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly ValidatorInterface $validator,
        private readonly TokenGenerator $tokenGenerator,
        private readonly Indexer $indexer,
        private readonly RequestGuesserInterface $requestGuesser
    ) {}

    public function __invoke(Arg $input): array
    {
        $this->formatInput(input: $input);
        $debateId = $input->offsetGet(offset: 'debateId');
        $debate = $this->globalIdResolver->resolve(uuidOrGlobalId: $debateId, userOrAnon: null);

        if (!$debate || !$debate instanceof Debate) {
            $this->logger->error(message: 'Unknown argument `debateId`.', context: ['id' => $debateId]);

            return $this->generateErrorPayload(message: self::UNKNOWN_DEBATE);
        }

        if (!$debate->getStep()->isOpen()) {
            $this->logger->error(message: 'The debate is not open.', context: ['id' => $debateId]);

            return $this->generateErrorPayload(message: self::CLOSED_DEBATE);
        }

        $captcha = $input->offsetGet(offset: 'captcha');
        $errors = $this->validator->validate(value: $captcha, constraints: [new CaptchaConstraint()]);
        if (\count(value: $errors) > 0) {
            return $this->generateErrorPayload(message: self::INVALID_CAPTCHA);
        }

        $type = $input->offsetGet(offset: 'type');

        $debateAnonymousVote = (new DebateAnonymousVote())
            ->setToken(token: $this->tokenGenerator->generateToken())
            ->setDebate(debate: $debate)
            ->setType(type: $type)
            ->setNavigator(navigator: $this->requestGuesser->getUserAgent())
            ->setIpAddress(ipAddress: $this->requestGuesser->getClientIp())
        ;
        self::setOrigin(vote: $debateAnonymousVote, input: $input);

        $this->em->persist($debateAnonymousVote);

        try {
            $this->em->flush();
            $this->indexer->index(entityFQN: DebateAnonymousVote::class, identifier: $debateAnonymousVote->getId());
            $this->indexer->finishBulk();
        } catch (DriverException $e) {
            $this->logger->error(
                message: __METHOD__ . ' => ' . $e->getErrorCode() . ' : ' . $e->getMessage()
            );

            throw new UserError(message: 'Internal error, please try again.');
        }

        return $this->generateSuccessFulPayload(vote: $debateAnonymousVote);
    }

    /**
     * @return array{token: null|string, debateAnonymousVote: DebateAnonymousVote, errorCode: null}
     */
    private function generateSuccessFulPayload(DebateAnonymousVote $vote): array
    {
        return [
            'token' => $vote->getToken(),
            'debateAnonymousVote' => $vote,
            'errorCode' => null,
        ];
    }

    /**
     * @return array{debateAnonymousVote: null, errorCode: string}
     */
    private function generateErrorPayload(string $message): array
    {
        return ['debateAnonymousVote' => null, 'errorCode' => $message];
    }

    private static function setOrigin(DebateAnonymousVote $vote, Arg $input): DebateAnonymousVote
    {
        $widgetOriginURI = $input->offsetGet(offset: 'widgetOriginURI');
        if ($widgetOriginURI) {
            $vote->setWidgetOriginUrl(url: $widgetOriginURI);
        }

        return $vote;
    }
}
