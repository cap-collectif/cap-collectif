<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Traits\ShieldRoleChangeTrait;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\UserAccountFormType;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class UpdateUserAccountMutation extends BaseUpdateProfile
{
    use MutationTrait;
    use ShieldRoleChangeTrait;

    /**
     * @return array<string, User>
     */
    public function __invoke(Argument $input, User $viewer, bool $shieldAuthorizationControls = false): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        $user = $viewer;

        if ($viewer->isAdmin() && isset($arguments[self::USER_ID])) {
            $userId = GlobalId::fromGlobalId(globalId: $arguments[self::USER_ID])['id'];

            /** @var User $user */
            $user = $this->userRepository->find(id: $userId);
        }
        unset($arguments[self::USER_ID]);

        if (!$user) {
            throw new UserError(message: 'User not found.');
        }

        if (
            !$viewer->hasRole(role: self::ROLE_SUPER_ADMIN)
            && \in_array(needle: self::ROLE_SUPER_ADMIN, haystack: $arguments['roles'] ?? [], strict: true)
            && !$user->hasRole(role: self::ROLE_SUPER_ADMIN)
        ) {
            throw new UserError(message: 'You are not able to add super_admin role to a user.');
        }

        $this->checkShieldRoleChange(user: $user, input: $arguments, controlsEnabled: $shieldAuthorizationControls);

        // If the viewer is ROLE_ADMIN but update a user with ROLE_SUPER_ADMIN
        // we have to make sure the user doesn't lose his ROLE_SUPER_ADMIN
        if (
            !$viewer->hasRole(role: self::ROLE_SUPER_ADMIN)
            && \array_key_exists(key: 'roles', array: $arguments)
            && !\in_array(needle: self::ROLE_SUPER_ADMIN, haystack: $arguments['roles'] ?? [], strict: true)
            && $user->hasRole(role: self::ROLE_SUPER_ADMIN)
        ) {
            $arguments['roles'][] = self::ROLE_SUPER_ADMIN;
        }

        $form = $this->formFactory->create(type: UserAccountFormType::class, data: $user, options: [
            'csrf_protection' => false,
            'isAdmin' => $user->isAdmin(),
        ]);
        $form->submit(submittedData: $arguments, clearMissing: false);

        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->em->flush();

        return [self::USER => $user];
    }
}
