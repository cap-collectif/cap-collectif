<?php

namespace Capco\AppBundle\GraphQL\Mutation\BlogSettings;

use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\GraphQL\Mutation\UpdateSiteParameterMutation;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UpdateBlogSettingMutation implements MutationInterface
{
    use MutationTrait;

    final public const BLOG_PARAMETER_NOT_FOUND = 'BLOG_PARAMETER_NOT_FOUND';
    final public const BLOG_PARAMETER_INVALID_VALUE = 'BLOG_PARAMETER_INVALID_VALUE';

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

        try {
            $siteParameter = $this->getSiteParameter(input: $input);
            $currentLocale = $siteParameter->getCurrentLocale();
            $value = (string) $input->offsetGet(offset: 'value');
            self::checkValue(siteParameter: $siteParameter, value: $value);
            $locale = $input->offsetGet(offset: 'locale');
            $siteParameter->setValue(value: $value, locale: $locale);
            $siteParameter->setCurrentLocale(locale: $locale);
            if ($this->validator->validate(value: $siteParameter)->count() > 0) {
                throw new UserError(message: self::BLOG_PARAMETER_INVALID_VALUE);
            }
            $siteParameter->setCurrentLocale(locale: $currentLocale);
            $siteParameter->setIsEnabled(isEnabled: (bool) $input->offsetGet(offset: 'isEnabled'));
            $siteParameter->mergeNewTranslations();
            $this->entityManager->flush();
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        $this->updateSiteParameterMutation->invalidateCache(siteParameter: $siteParameter);

        return ['siteParameter' => $siteParameter];
    }

    private function getSiteParameter(Argument $input): SiteParameter
    {
        $siteParameter = $this->repository->find(id: $input->offsetGet(offset: 'id'));

        if (!$siteParameter instanceof SiteParameter || 'pages.blog' !== $siteParameter->getCategory()) {
            throw new UserError(message: self::BLOG_PARAMETER_NOT_FOUND);
        }

        return $siteParameter;
    }

    private static function checkValue(SiteParameter $siteParameter, string $value): void
    {
        if (SiteParameter::TYPE_INTEGER === (int) $siteParameter->getType() && (!ctype_digit(text: $value) || (int) $value <= 0)) {
            throw new UserError(message: self::BLOG_PARAMETER_INVALID_VALUE);
        }
    }
}
