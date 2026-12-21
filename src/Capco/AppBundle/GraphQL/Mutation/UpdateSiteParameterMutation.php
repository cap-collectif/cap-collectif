<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Capco\AppBundle\Twig\FooterRuntime;
use Capco\AppBundle\Twig\ParametersRuntime;
use Capco\AppBundle\Twig\SiteParameterRuntime;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\HttpFoundation\RequestStack;

class UpdateSiteParameterMutation implements MutationInterface
{
    use MutationTrait;

    final public const INVALID_VALUE = 'INVALID_VALUE';

    final public const KEYNAME_RECEIVE_ADDRESS = 'admin.mail.notifications.receive_address';
    final public const KEYNAME_SEND_NAME = 'admin.mail.notifications.send_name';

    public function __construct(
        private readonly SiteParameterRepository $repository,
        private readonly SiteParameterRuntime $siteParamRuntime,
        private readonly EntityManagerInterface $entityManager,
        private readonly RedisCache $cache,
        protected RequestStack $requestStack
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        try {
            self::checkValue(input: $input);
            $siteParameter = $this->getSiteParameter(input: $input);
            self::updateSiteParameter(siteParameter: $siteParameter, input: $input);
            $this->entityManager->flush();
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        $this->invalidateCache(siteParameter: $siteParameter);

        return ['siteParameter' => $siteParameter];
    }

    public function invalidateCache(SiteParameter $siteParameter, ?string $locale = null): void
    {
        // Mutations that edit an arbitrary translation pass its locale explicitly. Other callers
        // keep the historical behavior of invalidating the current request's locale.
        $locale ??= $this->requestStack->getCurrentRequest()->getLocale();
        $keyname = $siteParameter->getKeyname();

        $this->siteParamRuntime->invalidateCache(key: $keyname, locale: $locale);
        $cacheDriver = $this->entityManager->getConfiguration()->getResultCacheImpl();
        $cacheDriver->delete(id: SiteParameterRepository::getValuesIfEnabledCacheKey(locale: $locale));
        $cacheDriver->delete(id: SiteParameterRepository::getValueCacheKey(locale: $locale, keyname: $keyname));

        $this->cache->deleteItem(key: ParametersRuntime::getCacheKey(locale: $locale));
        $this->cache->deleteItem(key: FooterRuntime::generateFooterLegalCacheKey(locale: $locale));
        $this->cache->deleteItem(key: FooterRuntime::generateFooterSocialNetworksCacheKey(locale: $locale));
    }

    private function getSiteParameter(Argument $input): SiteParameter
    {
        return $this->repository->findOneByKeyname($input->offsetGet(offset: 'keyname'));
    }

    private static function updateSiteParameter(SiteParameter $siteParameter, Argument $input): void
    {
        $siteParameter->setValue(value: $input->offsetGet(offset: 'value'), locale: $input->offsetGet(offset: 'locale'));
    }

    private static function checkValue(Argument $input): void
    {
        if (self::KEYNAME_RECEIVE_ADDRESS === $input->offsetGet(offset: 'keyname')) {
            if (!filter_var(value: $input->offsetGet(offset: 'value'), filter: \FILTER_VALIDATE_EMAIL)) {
                throw new UserError(message: self::INVALID_VALUE);
            }
        }
    }
}
