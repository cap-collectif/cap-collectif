<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\PublicDataType;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateProfilePublicDataMutation extends BaseUpdateProfile
{
    use MutationTrait;

    public function __construct(
        EntityManagerInterface $em,
        FormFactoryInterface $formFactory,
        LoggerInterface $logger,
        UserRepository $userRepository,
        private readonly Manager $toggleManager
    ) {
        parent::__construct(em: $em, formFactory: $formFactory, logger: $logger, userRepository: $userRepository);
    }

    /**
     * @return array<string, null|User>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $this->user = $viewer;
        $this->arguments = $input->getArrayCopy();
        if (isset($this->arguments[self::USER_ID])) {
            parent::__invoke(input: $input, viewer: $viewer);
        }

        $this->limitBiographyLength();
        if (!$this->toggleManager->isActive(name: 'user_type')) {
            // blocking bug, need to throw an exception and catch it into JS
            unset($this->arguments['userType']);
        }

        $form = $this->formFactory->create(type: PublicDataType::class, data: $this->user);

        try {
            $form->submit(submittedData: $this->arguments, clearMissing: false);
        } catch (\LogicException $e) {
            $this->logger->error(message: __METHOD__ . ' : ' . $e->getMessage());
        }

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . $form->getErrors(deep: true, flatten: false));

            throw new UserError(message: 'Can\'t update !');
        }

        $this->em->flush();

        return [self::USER => $this->user];
    }

    private function limitBiographyLength(): void
    {
        if (isset($this->arguments['biography']) && \strlen(string: (string) $this->arguments['biography']) > 256) {
            $this->arguments['biography'] = substr(string: (string) $this->arguments['biography'], offset: 0, length: 253) . '...';
        }
    }
}
