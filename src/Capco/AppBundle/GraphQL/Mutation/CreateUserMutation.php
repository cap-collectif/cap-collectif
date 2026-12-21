<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Traits\ShieldRoleChangeTrait;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\UserFormType;
use Doctrine\DBAL\Driver\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class CreateUserMutation implements MutationInterface
{
    use MutationTrait;
    use ShieldRoleChangeTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private FormFactoryInterface $formFactory,
        private LoggerInterface $logger
    ) {}

    /**
     * @return array<string, User>
     */
    public function __invoke(Argument $input, bool $shieldAuthorizationControls): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        $user = new User();
        $this->checkShieldRoleChange(user: $user, input: $arguments, controlsEnabled: $shieldAuthorizationControls);
        if (isset($arguments['roles']['ROLE_ADMIN'])) {
            $user->setSubscribedToActualitiesPosted(true);
        }

        $form = $this->formFactory->create(type: UserFormType::class, data: $user, options: [
            'csrf_protection' => false,
        ]);
        $form->submit(submittedData: $arguments, clearMissing: false);
        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . (string) $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        try {
            $this->em->persist($user);
            $this->em->flush();
        } catch (DriverException $e) {
            $this->logger->error(
                message: __METHOD__ . ' => ' . $e->getErrorCode() . ' : ' . $e->getMessage()
            );

            throw new BadRequestHttpException(message: 'Sorry, please retry.');
        }

        return ['user' => $user];
    }
}
