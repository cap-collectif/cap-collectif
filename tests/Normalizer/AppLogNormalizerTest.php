<?php

namespace Capco\Tests\Normalizer;

use Capco\AppBundle\Command\Serializer\AppLogNormalizer;
use Capco\AppBundle\Command\Serializer\BaseNormalizer;
use Capco\AppBundle\Entity\AppLog;
use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 *
 * @coversNothing
 */
class AppLogNormalizerTest extends TestCase
{
    private AppLogNormalizer $logAdminNormalizer;

    protected function setUp(): void
    {
        parent::setUp();

        $translator = $this->createMock(TranslatorInterface::class);

        $this->logAdminNormalizer = new AppLogNormalizer(translator: $translator);

        $translator->method('trans')
            ->willReturnCallback(fn ($key) => $key)
        ;
    }

    /**
     * @dataProvider normalizationDataProvider
     *
     * @param array<string, bool>        $context
     * @param array<string, null|string> $expectedResult
     *
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Uses loose array equality for the serialized export contract instead of asserting the
     * expected values and types precisely.
     */
    public function testNormalize(array $context, array $expectedResult): void
    {
        $user = new User();
        $user->setId(id: 1);
        $user->setEmail(email: 'test@test.com');
        $user->setUsername(username: 'test');

        $log = new AppLog();
        $log->setCreatedAt(createdAt: new \DateTime(datetime: '1990-11-30'));
        $log->setDescription(description: 'Une description');
        $log->setActionType(actionType: 'SHOW');
        $log->setIp(ip: '127.0.0.1');
        $log->setEntityId(entityId: 1);
        $log->setEntityType(entityType: Project::class);
        $log->setUser(user: $user);

        $result = $this->logAdminNormalizer->normalize(object: $log, format: null, context: $context);

        $this->assertEquals($expectedResult, $result);
    }

    /**
     * @return array<string, array<int, array<string, null|bool|string>>>
     */
    public function normalizationDataProvider(): array
    {
        $fullExportResult = [
            'export_app_log_created_at' => '1990-11-30 00:00:00',
            'export_app_log_description' => 'Une description',
            'export_app_log_ip' => '127.0.0.1',
            'export_app_log_user_email' => 'test@test.com',
            'export_app_log_user_username' => 'test',
            'export_app_log_action_type' => 'export_app_log_show_action_type',
        ];

        return [
            'Full Export' => [['is_full_export' => true, BaseNormalizer::IS_EXPORT_NORMALIZER => true], $fullExportResult],
        ];
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks the normalizer public result with real per-test domain objects and controlled
     * service responses.
     */
    public function testSupportsNormalization(): void
    {
        $this->assertTrue($this->logAdminNormalizer->supportsNormalization(data: new AppLog(), format: 'csv', context: [BaseNormalizer::IS_EXPORT_NORMALIZER => true]));
        $this->assertFalse($this->logAdminNormalizer->supportsNormalization(data: new AppLog(), format: 'csv'));
        $this->assertFalse($this->logAdminNormalizer->supportsNormalization(data: new \stdClass(), format: 'csv', context: [BaseNormalizer::IS_EXPORT_NORMALIZER => true]));
    }
}
