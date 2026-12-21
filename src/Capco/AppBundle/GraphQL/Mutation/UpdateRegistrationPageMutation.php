<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Capco\AppBundle\Twig\SiteParameterRuntime;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class UpdateRegistrationPageMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private SiteParameterRepository $siteParameterRepository,
        private EntityManagerInterface $em,
        private RedisCache $cache
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args)
    {
        $this->formatInput(input: $args);
        $customcode = $args->offsetGet(offset: 'customcode');
        $codeParameter = $this->siteParameterRepository->findOneBy(criteria: [
            'keyname' => SiteParameterRepository::REGISTRATION_PAGE_CODE_KEYNAME,
        ]);

        if ($codeParameter) {
            $codeParameter->setUpdatedAt(updatedAt: new \DateTime())->setValue(value: $customcode);
            $this->em->flush();
        }

        $this->cache->deleteItem(
            key: SiteParameterRuntime::CACHE_KEY
                . SiteParameterRepository::REGISTRATION_PAGE_CODE_KEYNAME
        );

        return ['customcode' => $codeParameter->getValue()];
    }
}
