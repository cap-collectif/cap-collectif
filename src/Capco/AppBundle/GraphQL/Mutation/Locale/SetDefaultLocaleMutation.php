<?php

namespace Capco\AppBundle\GraphQL\Mutation\Locale;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class SetDefaultLocaleMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private LocaleRepository $localeRepository
    ) {}

    /**
     * @return array<string, Locale>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        $localeId = $args->offsetGet(offset: 'id');
        $locale = $this->localeRepository->find(id: $localeId);
        if (!$locale instanceof Locale) {
            throw new UserError(message: "unknown locale : {$localeId}");
        }
        if (!$locale->isPublished()) {
            throw new UserError(message: "The locale {$localeId} is not published");
        }

        $locale = $this->changeDefaultLocale(newDefault: $locale);

        return compact(var_name: 'locale');
    }

    private function changeDefaultLocale(Locale $newDefault): Locale
    {
        $oldDefault = $this->localeRepository->findDefaultLocale();
        $oldDefault->unsetDefault();
        $newDefault->setDefault();

        $this->entityManager->flush();

        return $newDefault;
    }
}
