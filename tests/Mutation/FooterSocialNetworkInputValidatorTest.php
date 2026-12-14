<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Enum\FooterSocialNetworkErrorCode;
use Capco\AppBundle\GraphQL\Mutation\FooterSocialNetwork\CreateFooterSocialNetworkMutation;
use Capco\AppBundle\GraphQL\Mutation\FooterSocialNetwork\FooterSocialNetworkInputValidator;
use Capco\AppBundle\GraphQL\Mutation\FooterSocialNetwork\UpdateFooterSocialNetworkMutation;
use Capco\AppBundle\Repository\FooterSocialNetworkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 */
class FooterSocialNetworkInputValidatorTest extends TestCase
{
    private EntityManagerInterface&MockObject $entityManager;
    private FooterSocialNetworkRepository&MockObject $footerSocialNetworkRepository;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->footerSocialNetworkRepository = $this->createMock(FooterSocialNetworkRepository::class);
    }

    /**
     * @dataProvider provideValidInputs
     *
     * @param array{title: string, link: string, style: string} $input
     *
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks the public input validation rule with explicit boundary values and a named data
     * provider.
     */
    public function testAcceptsValuesAtDatabaseColumnLimits(array $input): void
    {
        self::assertNull(FooterSocialNetworkInputValidator::getErrorCode(input: new Argument(rawArguments: $input)));
    }

    /** @return iterable<string, array{0: array{title: string, link: string, style: string}}> */
    public static function provideValidInputs(): iterable
    {
        yield 'maximum lengths' => [[
            'title' => str_repeat(string: 'a', times: 255),
            'link' => str_repeat(string: 'b', times: 255),
            'style' => str_repeat(string: 'c', times: 20),
        ]];
    }

    /**
     * @dataProvider provideInvalidInputs
     *
     * @param array{title: string, link: string, style: string} $input
     *
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Invokes GraphQL mutations directly with mocked dependencies instead of verifying the
     * HTTP contract and persisted effects.
     */
    public function testCreateDoesNotPersistValuesExceedingDatabaseColumnLimits(array $input): void
    {
        $mutation = new CreateFooterSocialNetworkMutation(footerSocialNetworkRepository: $this->footerSocialNetworkRepository, entityManager: $this->entityManager);

        $this->entityManager->expects(self::never())->method('persist');
        $this->entityManager->expects(self::never())->method('flush');

        self::assertSame(
            ['footerSocialNetwork' => null, 'errorCode' => FooterSocialNetworkErrorCode::VALUE_TOO_LONG],
            $mutation(input: new Argument(rawArguments: ['input' => $input]))
        );
    }

    /**
     * @dataProvider provideInvalidInputs
     *
     * @param array{title: string, link: string, style: string} $input
     *
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Invokes GraphQL mutations directly with mocked dependencies instead of verifying the
     * HTTP contract and persisted effects.
     */
    public function testUpdateDoesNotPersistValuesExceedingDatabaseColumnLimits(array $input): void
    {
        $mutation = new UpdateFooterSocialNetworkMutation(footerSocialNetworkRepository: $this->footerSocialNetworkRepository, entityManager: $this->entityManager);

        $this->footerSocialNetworkRepository->expects(self::never())->method('find');
        $this->entityManager->expects(self::never())->method('flush');

        self::assertSame(
            ['footerSocialNetwork' => null, 'errorCode' => FooterSocialNetworkErrorCode::VALUE_TOO_LONG],
            $mutation(input: new Argument(rawArguments: ['input' => ['id' => 'footer-social-network-id'] + $input]))
        );
    }

    /** @return iterable<string, array{0: array{title: string, link: string, style: string}}> */
    public static function provideInvalidInputs(): iterable
    {
        yield 'title' => [[
            'title' => str_repeat(string: 'a', times: 256),
            'link' => 'https://example.test',
            'style' => 'facebook',
        ]];

        yield 'link' => [[
            'title' => 'Facebook',
            'link' => str_repeat(string: 'a', times: 256),
            'style' => 'facebook',
        ]];

        yield 'style' => [[
            'title' => 'Facebook',
            'link' => 'https://example.test',
            'style' => str_repeat(string: 'a', times: 21),
        ]];
    }
}
