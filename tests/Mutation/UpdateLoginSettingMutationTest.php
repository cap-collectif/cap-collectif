<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\GraphQL\Mutation\LoginSettings\UpdateLoginSettingMutation;
use Capco\AppBundle\GraphQL\Mutation\UpdateSiteParameterMutation;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Capco\AppBundle\Toggle\Manager;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Invokes GraphQL mutations directly with mocked dependencies instead of verifying the HTTP
 * contract and persisted effects.
 */
class UpdateLoginSettingMutationTest extends TestCase
{
    public function testInvalidatesEveryEnabledLocaleWhenOnlyThePublishingStateChanges(): void
    {
        $siteParameter = (new SiteParameter())
            ->setCategory(category: UpdateLoginSettingMutation::CATEGORY)
            ->setIsEnabled(isEnabled: true)
        ;

        $repository = $this->createMock(SiteParameterRepository::class);
        $repository->expects($this->once())->method('find')->with('login-setting-id')->willReturn($siteParameter);

        $localeRepository = $this->createMock(LocaleRepository::class);
        $localeRepository
            ->expects($this->once())
            ->method('findEnabledLocalesCodes')
            ->willReturn(['EN_GB', 'FR_FR'])
        ;

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');
        $entityManager->expects($this->once())->method('refresh')->with($siteParameter);

        $updateSiteParameterMutation = $this->createMock(UpdateSiteParameterMutation::class);
        $updateSiteParameterMutation
            ->expects($this->exactly(2))
            ->method('invalidateCache')
            ->withConsecutive([$siteParameter, 'EN_GB'], [$siteParameter, 'FR_FR'])
        ;

        $mutation = new UpdateLoginSettingMutation(
            repository: $repository,
            localeRepository: $localeRepository,
            entityManager: $entityManager,
            updateSiteParameterMutation: $updateSiteParameterMutation,
            toggleManager: $this->createMock(Manager::class)
        );

        $payload = $mutation(input: new Argument(rawArguments: ['input' => [
            'id' => 'login-setting-id',
            'isEnabled' => false,
            'translations' => [],
        ]]));

        self::assertSame($siteParameter, $payload['siteParameter']);
        self::assertFalse($siteParameter->getIsEnabled());
    }
}
