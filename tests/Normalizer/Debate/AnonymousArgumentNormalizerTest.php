<?php

namespace Capco\Tests\Normalizer\Debate;

use Capco\AppBundle\Command\Serializer\BaseNormalizer;
use Capco\AppBundle\Command\Serializer\DebateAnonymousArgumentNormalizer;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 *
 * @coversNothing
 */
class AnonymousArgumentNormalizerTest extends TestCase
{
    private DebateAnonymousArgumentNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $translator = $this->createMock(TranslatorInterface::class);
        $this->normalizer = new DebateAnonymousArgumentNormalizer(translator: $translator);

        $translator->method('trans')
            ->willReturnCallback(fn ($key) => $key)
        ;
    }

    /**
     * @dataProvider normalizationDataProvider
     *
     * @throws ExceptionInterface
     *
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Uses loose array equality for the serialized export contract instead of asserting the
     * expected values and types precisely.
     */
    public function testNormalize(mixed $context, mixed $expectedResult): void
    {
        $debate = new Debate();
        $anonymousArgument = new DebateAnonymousArgument(debate: $debate);
        $anonymousArgument->setId(id: 1);
        $anonymousArgument->setEmail(email: 'amelie.lecoz00@gmail.com');
        $anonymousArgument->setConsentInternalCommunication(consentInternalCommunication: true);

        $result = $this->normalizer->normalize(object: $anonymousArgument, format: null, context: $context);

        $this->assertEquals($expectedResult, $result);
    }

    /**
     * @return array<string, array<int, array<string, null|bool|ExportVariantsEnum|string>>>
     */
    public function normalizationDataProvider(): array
    {
        $simplifiedExportResult = [
            'export_participant_user_id' => null,
            'export_participant_username' => null,
            'export_participant_user_email' => 'amelie.lecoz00@gmail.com',
            'export_participant_consent_internal_communication' => 'Oui',
            'export_participant_phone' => null,
            'export_participant_type' => null,
            'export_participant_firstname' => null,
            'export_participant_lastname' => null,
            'global.export.usage-first-name' => null,
            'global.export.usage-last-name' => null,
            'export_participant_date_of_birth' => null,
            'export_participant_postal_address' => null,
            'export_participant_zip_code' => null,
            'export_participant_city' => null,
            'export_participant_profile_url' => null,
            'export_participant_identification_code' => null,
        ];

        $fullExportResult = $simplifiedExportResult + [
            'export_participant_user_created_at' => null,
            'export_participant_user_updated_at' => null,
            'export_participant_user_last_login' => null,
            'export_participant_user_roles_text' => null,
            'export_participant_user_enabled' => null,
            'export_participant_user_is_email_confirmed' => null,
            'export_participant_user_locked' => null,
            'export_participant_user_is_phone_confirmed' => null,
            'export_participant_gender' => null,
            'export_participant_website_url' => null,
            'export_participant_biography' => null,
            'export_participant_is_france_connect_associated' => null,
        ];

        return [
            'Partial Export' => [[
                BaseNormalizer::EXPORT_VARIANT => ExportVariantsEnum::SIMPLIFIED, BaseNormalizer::IS_EXPORT_NORMALIZER => true, ], $simplifiedExportResult],
            'Full Export' => [[
                BaseNormalizer::EXPORT_VARIANT => ExportVariantsEnum::FULL, BaseNormalizer::IS_EXPORT_NORMALIZER => true, ], $fullExportResult],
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
        $debate = new Debate();
        $this->assertTrue($this->normalizer->supportsNormalization(data: new DebateAnonymousArgument(debate: $debate), format: 'csv', context: [BaseNormalizer::IS_EXPORT_NORMALIZER => true]));
        $this->assertFalse($this->normalizer->supportsNormalization(data: new DebateAnonymousArgument(debate: $debate), format: 'csv'));
        $this->assertFalse($this->normalizer->supportsNormalization(data: new \stdClass(), format: 'csv', context: [BaseNormalizer::IS_EXPORT_NORMALIZER => true]));
    }
}
