<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Enum\ResetPasswordErrorCode;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Form\Type\PasswordFormType;
use Capco\UserBundle\Security\PasswordResetService;
use Capco\UserBundle\Security\UserLoginService;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Security\Core\Exception\AccountStatusException;
use Symfony\Contracts\Translation\TranslatorInterface;

class ResetPasswordMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly SessionInterface $session,
        private readonly FormFactoryInterface $formFactory,
        private readonly PasswordResetService $passwordReset,
        private readonly UserLoginService $loginManager,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $logger,
        private readonly string $firewallName,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        $token = $args->offsetGet(offset: 'token');
        $user = $this->passwordReset->findUserByToken(token: $token);
        if (null === $user || !$this->passwordReset->hasActiveResetRequest(user: $user)) {
            return $this->invalidLink();
        }
        $data = ['plainPassword' => $args->offsetGet(offset: 'password')];
        $form = $this->formFactory->create(type: PasswordFormType::class, data: $user, options: [
            'csrf_protection' => false,
        ]);
        $form->submit(submittedData: $data);
        if ($form->isSubmitted() && $form->isValid()) {
            if (!$this->passwordReset->resetPassword(user: $user, token: $token, password: $form->get(name: 'plainPassword')->getData())) {
                return $this->invalidLink();
            }

            try {
                $this->loginManager->loginUser(firewallName: $this->firewallName, user: $user);
            } catch (AccountStatusException) {
                return [
                    'errorCode' => ResetPasswordErrorCode::PasswordChangedLoginUnavailable->value,
                    'error' => 'Password changed. Automatic login is unavailable.',
                ];
            }

            $flashBag = $this->session->getFlashBag();
            if ($flashBag) {
                $flashBag->add(
                    'user_success',
                    $this->translator->trans(id: 'resetting.flash.success', parameters: [], domain: 'CapcoAppBundle')
                );
            }

            return [
                'user' => $user,
            ];
        }
        if (\count(value: $form->getErrors(deep: true)) > 0) {
            $this->logger->error(message: __METHOD__ . ' : ' . (string) $form->getErrors(deep: true, flatten: false));
        }

        return [
            'errorCode' => ResetPasswordErrorCode::InvalidPassword->value,
            'error' => 'Form not valid.',
        ];
    }

    /** @return array{errorCode: string, error: string} */
    private function invalidLink(): array
    {
        return [
            'errorCode' => ResetPasswordErrorCode::InvalidOrExpiredToken->value,
            'error' => 'The password reset link is invalid or has expired.',
        ];
    }
}
