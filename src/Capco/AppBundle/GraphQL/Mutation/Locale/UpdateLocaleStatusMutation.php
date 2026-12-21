<?php

namespace Capco\AppBundle\GraphQL\Mutation\Locale;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Exception\LocaleConfigurationException;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class UpdateLocaleStatusMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private LocaleRepository $localeRepository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        $localesInput = $args->offsetGet(offset: 'locales');
        $locales = [];
        foreach ($localesInput as $localeInput) {
            $locales[] = $this->updateLocaleFromInput(localeInput: $localeInput);
        }

        $this->entityManager->flush();

        // @todo set the method as static
        return ['locales' => (new ConnectionBuilder())->connectionFromArray(array: $locales)];
    }

    private function updateLocaleFromInput(array $localeInput): Locale
    {
        $locale = $this->getLocaleFromInput(localeInput: $localeInput);
        $enabled = $localeInput['isEnabled'] ?? null;
        $published = $localeInput['isPublished'] ?? null;
        self::updateLocaleWithEnableAndPublish(locale: $locale, enabled: $enabled, published: $published);

        return $locale;
    }

    private function getLocaleFromInput(array $localeInput): Locale
    {
        $locale = $this->localeRepository->find(id: $localeInput['id']);
        if (!$locale instanceof Locale) {
            throw new UserError(message: 'unknown locale : ' . $localeInput['id']);
        }

        return $locale;
    }

    private static function updateLocaleWithEnableAndPublish(
        Locale $locale,
        ?bool $enabled,
        ?bool $published
    ): Locale {
        try {
            if ($enabled) {
                $locale->enable();
            }
            if (false === $published) {
                $locale->unpublish();
            } elseif ($published) {
                $locale->publish();
            }
            if (false === $enabled) {
                $locale->disable();
            }
        } catch (LocaleConfigurationException) {
            throw new UserError(message: 'Locale configuration error');
        }

        return $locale;
    }
}
