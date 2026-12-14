<?php

namespace Capco\AppBundle\GraphQL\Mutation\Profile;

use Capco\AppBundle\GraphQL\Mutation\BaseUpdateProfile;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\ChangePasswordFormType;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateProfilePasswordMutation extends BaseUpdateProfile
{
    use MutationTrait;

    public function __construct(
        EntityManagerInterface $em,
        FormFactoryInterface $formFactory,
        LoggerInterface $logger,
        UserRepository $userRepository,
        private readonly Publisher $publisher
    ) {
        parent::__construct(em: $em, formFactory: $formFactory, logger: $logger, userRepository: $userRepository);
    }

    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        $form = $this->formFactory->create(type: ChangePasswordFormType::class, data: null, options: [
            'csrf_protection' => false,
        ]);
        $form->submit(
            submittedData: [
                'current_password' => $arguments['current_password'],
                'new_password' => $arguments['new_password'],
            ],
            clearMissing: false
        );
        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . (string) $form->getErrors(deep: true, flatten: false));

            return [self::USER => $viewer, 'error' => 'user.password.not_current'];
        }
        $this->logger->debug(message: __METHOD__ . ' : ' . $viewer->getId());
        $viewer->setPlainPassword(plainPassword: $arguments['new_password']);
        $viewer->setUpdatedAt(updatedAt: new \DateTime());
        $this->em->flush();
        $this->publisher->publish(
            messageType: 'user.password',
            message: new Message(
                body: json_encode(value: [
                    'userId' => $viewer->getId(),
                ])
            )
        );

        return [self::USER => $viewer];
    }
}
