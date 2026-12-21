<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\UsernameType;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateUsernameMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @return array<string, User>
     */
    public function __invoke(Argument $input, User $user): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();

        $form = $this->formFactory->create(type: UsernameType::class, data: $user, options: [
            'csrf_protection' => false,
        ]);
        $form->submit(submittedData: $arguments, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . (string) $form->getErrors(deep: true, flatten: false));

            throw new UserError(message: 'Can\'t update !');
        }

        $this->em->flush();

        return ['viewer' => $user];
    }
}
