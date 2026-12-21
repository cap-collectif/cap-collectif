<?php

namespace Capco\AppBundle\GraphQL\Mutation\Locale;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class SetUserDefaultLocaleMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly LocaleRepository $localeRepository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args, User $viewer): array
    {
        $this->formatInput(input: $args);
        $code = $args->offsetGet(offset: 'code');
        if ($viewer->isAdmin() && null !== $args->offsetGet(offset: 'userId')) {
            $userId = $args->offsetGet(offset: 'userId');
            $user = $this->userRepository->find(id: GlobalId::fromGlobalId(globalId: $userId)['id']);
            if (null === $user) {
                throw new BadRequestHttpException(message: 'The userId provided does not match any user.');
            }
        }
        $updatedUser = $this->setUserDefaultLocale(user: $user ?? $viewer, code: $code);
        if (null === $updatedUser) {
            throw new BadRequestHttpException(message: "The locale with code {$code} does not exist.");
        }

        return compact(var_name: 'code');
    }

    public function setUserDefaultLocale(User $user, ?string $code): ?User
    {
        if (null === $user) {
            throw new BadRequestHttpException(message: 'You must provide a userId or be connected.');
        }

        if ($code && !$this->localeRepository->findOneBy(criteria: ['code' => $code, 'published' => true])) {
            throw new BadRequestHttpException(message: "The locale with code {$code} does not exist or is not enabled.");
        }

        $user->setLocale(locale: $code);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
