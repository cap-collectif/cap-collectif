<?php

namespace Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Mailer\SendInBlue\SendInBluePublisher;
use Capco\AppBundle\Notifier\DebateNotifier;
use Capco\AppBundle\Repository\Debate\DebateAnonymousArgumentRepository;
use Capco\AppBundle\Repository\DebateArgumentRepository;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CreateDebateAnonymousArgumentMutation extends CreateDebateArgumentMutation
{
    public function __construct(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        DebateArgumentRepository $repository,
        DebateAnonymousArgumentRepository $anonymousRepository,
        AuthorizationCheckerInterface $authorizationChecker,
        Indexer $indexer,
        ValidatorInterface $validator,
        TokenGenerator $tokenGenerator,
        DebateNotifier $debateNotifier,
        RequestGuesserInterface $requestGuesser,
        private readonly SendInBluePublisher $sendInBluePublisher
    ) {
        parent::__construct(
            em: $em,
            globalIdResolver: $globalIdResolver,
            repository: $repository,
            anonymousRepository: $anonymousRepository,
            authorizationChecker: $authorizationChecker,
            indexer: $indexer,
            validator: $validator,
            tokenGenerator: $tokenGenerator,
            debateNotifier: $debateNotifier,
            requestGuesser: $requestGuesser
        );
    }

    public function __invoke(Arg $input, ?User $viewer = null): array
    {
        try {
            $debate = $this->getDebateFromInput(input: $input, viewer: null);
            self::checkDebateIsOpen(debate: $debate);
            $this->checkCreateRights(debate: $debate, viewer: null, input: $input);

            $debateArgument = (new DebateAnonymousArgument(debate: $debate))
                ->setEmail(email: $input->offsetGet(offset: 'email'))
                ->setUsername(username: $input->offsetGet(offset: 'username'))
                ->setConsentInternalCommunication(consentInternalCommunication: $input->offsetGet(offset: 'consentInternalCommunication'))
                ->setToken(token: $this->tokenGenerator->generateToken())
            ;
            if (true === $input->offsetGet(offset: 'consentInternalCommunication')) {
                $this->sendInBluePublisher->pushToSendinblue(
                    method: 'addEmailToSendInBlue',
                    args: [
                        'email' => $input->offsetGet(offset: 'email'),
                        'data' => ['DEBATS_PROJETS' => $debate->getProject()->getTitle()],
                    ]
                );
            }

            self::setDebateArgumentOrigin(argument: $debateArgument, input: $input);
            self::setDebateArgumentContent(debateArgument: $debateArgument, input: $input);

            $this->saveAndIndex(debateArgument: $debateArgument);
            $this->debateNotifier->sendArgumentConfirmation(argument: $debateArgument);
            $token = $debateArgument->getToken();
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        return compact('debateArgument', 'token');
    }
}
