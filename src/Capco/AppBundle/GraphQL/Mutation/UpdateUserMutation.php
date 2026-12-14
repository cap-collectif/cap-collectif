<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Traits\ShieldRoleChangeTrait;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\FormValidationErrorsTraits;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\UserDataFormType;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateUserMutation implements MutationInterface
{
    use FormValidationErrorsTraits;
    use MutationTrait;
    use ShieldRoleChangeTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly Manager $toggleManager,
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    /**
     * @return array{'user': null|User, 'validationErrors': null|false|non-empty-string}
     */
    public function __invoke(Argument $input, User $viewer, bool $shieldAuthorizationControls): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();

        $user = $this->getUser(arguments: $arguments);
        $this->checkShieldRoleChange(user: $user, input: $arguments, controlsEnabled: $shieldAuthorizationControls);
        $this->handlePhone(arguments: $arguments, user: $user);
        $this->handleUserType(arguments: $arguments);

        $form = $this->formFactory->create(type: UserDataFormType::class, data: $user, options: [
            'csrf_protection' => false,
        ]);

        $form->submit(submittedData: $arguments, clearMissing: false);

        $validationErrors = $this->getFormValidationErrors(form: $form);

        if (!empty($validationErrors)) {
            return ['user' => null, 'validationErrors' => json_encode(value: $validationErrors)];
        }

        $this->em->flush();

        return ['user' => $user, 'validationErrors' => null];
    }

    /**
     * @param array<mixed> $arguments
     */
    private function getUser(array &$arguments): User
    {
        $userId = $arguments['userId'];
        $user = $this->globalIdResolver->resolve(uuidOrGlobalId: $userId);

        if (!$user instanceof User) {
            throw new UserError(message: 'User not found.');
        }

        unset($arguments['userId']);

        return $user;
    }

    /**
     * @param array<mixed> $arguments
     */
    private function handlePhone(array &$arguments, User $user): void
    {
        $oldPhone = $user->getPhone();
        $newPhone = $arguments['phone'] ?? null;

        if (!$newPhone || ($oldPhone !== $newPhone)) {
            $arguments['phoneConfirmed'] = false;
        }
    }

    /**
     * @param array<mixed> $arguments
     */
    private function handleUserType(array &$arguments): void
    {
        $userType = $arguments['user_type'] ?? null;
        $toggleEnabled = $this->toggleManager->isActive(name: Manager::user_type);
        if ($userType && !$toggleEnabled) {
            throw new UserError(message: 'user_type feature is not enabled.');
        }
    }
}
