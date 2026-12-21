<?php

namespace Capco\AppBundle\GraphQL\Mutation\Mailing;

use Capco\AppBundle\Entity\SenderEmail;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SenderEmailRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class SelectSenderEmailMutation implements MutationInterface
{
    use MutationTrait;

    final public const UNKNOWN_SENDER_EMAIL = 'UNKNOWN_SENDER_EMAIL';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SenderEmailRepository $repository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input)
    {
        $this->formatInput(input: $input);

        try {
            $senderEmail = $this->getSenderEmail(input: $input);
            if (!$senderEmail->isDefault()) {
                $previousDefault = $this->getDefaultSenderEmail();
                $previousDefault->setIsDefault(isDefault: false);
                $senderEmail->setIsDefault(isDefault: true);
                $this->em->flush();
            }
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        return ['senderEmail' => $senderEmail];
    }

    private function getSenderEmail(Argument $input): SenderEmail
    {
        $id = GlobalId::fromGlobalId(globalId: $input->offsetGet(offset: 'senderEmail'))['id'];
        if ($id) {
            $senderEmail = $this->repository->find(id: $id);
            if ($senderEmail) {
                return $senderEmail;
            }
        }

        throw new UserError(message: self::UNKNOWN_SENDER_EMAIL);
    }

    private function getDefaultSenderEmail(): SenderEmail
    {
        return $this->repository->findOneBy(criteria: ['isDefault' => true]);
    }
}
