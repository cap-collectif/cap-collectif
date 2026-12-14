<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Manager\ContributionManager;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\PasswordFormType;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\UserLoginService;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ResetPasswordMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly SessionInterface $session,
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly UserRepository $userRepository,
        private readonly UserLoginService $loginManager,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $logger,
        private readonly string $firewallName,
        private readonly ContributionManager $contributionManager
    ) {}

    public function __invoke(Argument $args): array
    {
        $this->formatInput($args);
        $token = $args->offsetGet('token');
        $user = $this->userRepository->findOneBy(['resetPasswordToken' => $token]);
        if (null === $user) {
            return [
                'error' => sprintf(
                    'The user with "confirmation token" does not exist for value "%s"',
                    $token
                ),
            ];
        }
        $data = ['plainPassword' => $args->offsetGet('password')];
        $form = $this->formFactory->create(PasswordFormType::class, $user, [
            'csrf_protection' => false,
        ]);
        $form->submit($data);
        if ($form->isSubmitted() && $form->isValid()) {
            if (!$user->isEmailConfirmed()) {
                $this->contributionManager->confirmAndPublish(
                    contributor: $user,
                    confirm: static function (User $confirmedUser): void {
                        $confirmedUser->setEnabled(enabled: true);
                        $confirmedUser->setConfirmationToken(confirmationToken: null);
                        $confirmedUser->setConfirmedAccountAt(confirmedAccountAt: new \DateTime());
                    }
                );
                $this->contributionManager->publishContributions(contributor: $user);
            }

            $this->em->flush();
            $flashBag = $this->session->getFlashBag();
            if ($flashBag) {
                $flashBag->add(
                    'user_success',
                    $this->translator->trans('resetting.flash.success', [], 'CapcoAppBundle')
                );
            }
            $this->loginManager->loginUser($this->firewallName, $user);

            return [
                'user' => $user,
            ];
        }
        foreach ($form->getErrors(true) as $error) {
            $this->logger->error(__METHOD__ . ' : ' . (string) $form->getErrors(true, false));
        }

        return [
            'error' => 'Form not valid.',
        ];
    }
}
