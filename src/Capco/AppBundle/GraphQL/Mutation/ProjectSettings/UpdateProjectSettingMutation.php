<?php

namespace Capco\AppBundle\GraphQL\Mutation\ProjectSettings;

use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\Entity\SiteParameterTranslation;
use Capco\AppBundle\GraphQL\Mutation\UpdateSiteParameterMutation;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UpdateProjectSettingMutation implements MutationInterface
{
    use MutationTrait;

    final public const PROJECT_PARAMETER_NOT_FOUND = 'PROJECT_PARAMETER_NOT_FOUND';
    final public const INVALID_VALUE = 'INVALID_VALUE';

    public function __construct(
        private readonly SiteParameterRepository $repository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UpdateSiteParameterMutation $updateSiteParameterMutation,
        private readonly ValidatorInterface $validator
    ) {}

    /**
     * @return array{siteParameter?: SiteParameter, errorCode?: string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $locale = $input->offsetGet(offset: 'locale');

        try {
            $siteParameter = $this->repository->find(id: $input->offsetGet(offset: 'id'));
            if (!$siteParameter instanceof SiteParameter || 'pages.projects' !== $siteParameter->getCategory()) {
                throw new UserError(message: self::PROJECT_PARAMETER_NOT_FOUND);
            }

            $value = (string) $input->offsetGet(offset: 'value');
            if (SiteParameter::TYPE_INTEGER === (int) $siteParameter->getType() && (!ctype_digit(text: $value) || (int) $value <= 0)) {
                throw new UserError(message: self::INVALID_VALUE);
            }

            // The entity may already be managed with a translation collection that was initialized
            // for only one locale. Complete it before updating so setValue() finds an existing
            // translation and the validator reads the value that is actually being edited.
            $this->loadTranslations(siteParameter: $siteParameter);
            $siteParameter->setValue(value: $value, locale: $locale);
            $siteParameter->setCurrentLocale(locale: $locale);
            $siteParameter->setIsEnabled(isEnabled: (bool) $input->offsetGet(offset: 'isEnabled'));
            $siteParameter->mergeNewTranslations();
            if (0 !== $this->validator->validate(value: $siteParameter)->count()) {
                throw new UserError(message: self::INVALID_VALUE);
            }
            $this->entityManager->flush();
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        $this->updateSiteParameterMutation->invalidateCache(siteParameter: $siteParameter, locale: $locale);

        return ['siteParameter' => $siteParameter];
    }

    private function loadTranslations(SiteParameter $siteParameter): void
    {
        if (!$siteParameter->isTranslatable()) {
            return;
        }

        $translations = $this->entityManager
            ->getRepository(SiteParameterTranslation::class)
            ->findBy(criteria: ['translatable' => $siteParameter])
        ;

        foreach ($translations as $translation) {
            $siteParameter->addTranslation(translation: $translation);
        }
    }
}
