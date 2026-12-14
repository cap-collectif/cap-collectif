<?php

namespace Capco\Tests\Normalizer;

use Capco\AppBundle\Command\Serializer\BaseNormalizer;
use Capco\AppBundle\Command\Serializer\ParticipantNormalizer;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Security\UserIdentificationCode;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\GraphQL\Resolver\User\UserRolesTextResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use Capco\UserBundle\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 *
 * @coversNothing
 */
class ParticipantNormalizerTest extends TestCase
{
    private ParticipantNormalizer $participantNormalizer;

    protected function setUp(): void
    {
        parent::setUp();

        $translator = $this->createMock(TranslatorInterface::class);
        $userRolesTextResolver = $this->createMock(UserRolesTextResolver::class);
        $userUrlResolver = $this->createMock(UserUrlResolver::class);

        $this->participantNormalizer = new ParticipantNormalizer(userRolesTextResolver: $userRolesTextResolver, userUrlResolver: $userUrlResolver, translator: $translator);

        $translator->method('trans')
            ->willReturnCallback(fn ($key) => $key)
        ;
    }

    public function testCsvTranslatesOnlyAnonymizedParticipantNames(): void
    {
        $key = 'global.user.anonymized';
        $translator = new Translator(locale: 'fr-FR');
        $translator->addLoader(format: 'array', loader: new ArrayLoader());
        $translator->addResource(format: 'array', resource: [$key => 'Profil anonymisé'], locale: 'fr-FR', domain: 'CapcoAppBundle');

        $normalizer = new ParticipantNormalizer(userRolesTextResolver: $this->createStub(UserRolesTextResolver::class), userUrlResolver: $this->createStub(UserUrlResolver::class), translator: $translator);
        $serializer = new Serializer(normalizers: [$normalizer], encoders: [new CsvEncoder()]);
        $active = (new Participant())->setUsername(username: $key);
        $anonymized = (new Participant())->setUsername(username: $key)->setAnonymizedAt(anonymizedAt: new \DateTime());

        $csv = $serializer->serialize(data: [$anonymized, $active], format: 'csv', context: [
            BaseNormalizer::IS_EXPORT_NORMALIZER => true,
            BaseNormalizer::EXPORT_VARIANT => ExportVariantsEnum::SIMPLIFIED,
        ]);

        $rows = $serializer->decode(data: $csv, format: 'csv');
        self::assertSame(['Profil anonymisé', $key], array_column(array: $rows, column_key: 'export_participant_username'));
    }

    /**
     * @dataProvider normalizationDataProvider
     *
     * @param array<string, bool>        $context
     * @param array<string, null|string> $expectedResult
     *
     * @throws ExceptionInterface
     *
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Uses loose array equality for the serialized export contract instead of asserting the
     * expected values and types precisely.
     */
    public function testNormalize(array $context, array $expectedResult): void
    {
        $user = new User();
        $userIdentificationCode = new UserIdentificationCode();
        $userIdentificationCode->setIdentificationCode(identificationCode: 'abcdef');

        $expectedEmail = 'amelie.lecoz00@gmail.com';
        $user->setId(id: 1);
        $user->setUsername(username: 'amelie.lecoz');
        $user->setEmail(email: $expectedEmail);
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
        $user->setPhone(phone: '0987654321');
        $user->setFirstName(firstname: 'Amélie');
        $user->setLastName(lastname: 'Le Coz');
        $user->setUsageFirstname(usageFirstname: 'Lia');
        $user->setUsageLastname(usageLastname: 'Martin');
        $user->setDateOfBirth(dateOfBirth: new \DateTime(datetime: '1990-11-30'));
        $user->setZipCode(zipCode: '75000');
        $user->setCity(city: 'Paris');
        $user->setUserIdentificationCode(userIdentificationCode: $userIdentificationCode);
        $user->setGender(gender: 'f');
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new \DateTime(datetime: '2021-01-01'));

        $result = $this->participantNormalizer->normalize(object: $user, format: null, context: $context);

        $this->assertEquals($result, $expectedResult);
    }

    /**
     * @return array<string, array<int, array<string, null|bool|ExportVariantsEnum|string>>>
     */
    public function normalizationDataProvider(): array
    {
        $simplifiedExportResult = [
            'export_participant_user_id' => '1',
            'export_participant_username' => 'amelie.lecoz',
            'export_participant_user_email' => 'amelie.lecoz00@gmail.com',
            'export_participant_consent_internal_communication' => 'Oui',
            'export_participant_phone' => '0987654321',
            'export_participant_type' => null,
            'export_participant_firstname' => 'Amélie',
            'export_participant_lastname' => 'Le Coz',
            'global.export.usage-first-name' => 'Lia',
            'global.export.usage-last-name' => 'Martin',
            'export_participant_date_of_birth' => '1990-11-30 00:00:00',
            'export_participant_postal_address' => null,
            'export_participant_zip_code' => '75000',
            'export_participant_city' => 'Paris',
            'export_participant_profile_url' => '',
            'export_participant_identification_code' => 'abcdef',
        ];

        $fullExportResult = $simplifiedExportResult + [
            'export_participant_user_created_at' => '2021-01-01 00:00:00',
            'export_participant_user_updated_at' => null,
            'export_participant_user_last_login' => null,
            'export_participant_user_roles_text' => '',
            'export_participant_user_enabled' => 'Oui',
            'export_participant_user_is_email_confirmed' => 'Oui',
            'export_participant_user_locked' => 'Non',
            'export_participant_user_is_phone_confirmed' => 'Non',
            'export_participant_gender' => 'f',
            'export_participant_website_url' => null,
            'export_participant_biography' => null,
            'export_participant_is_france_connect_associated' => 'Non',
        ];

        return [
            'Partial Export' => [[BaseNormalizer::EXPORT_VARIANT => ExportVariantsEnum::SIMPLIFIED, BaseNormalizer::IS_EXPORT_NORMALIZER => true], $simplifiedExportResult],
            'Full Export' => [[BaseNormalizer::EXPORT_VARIANT => ExportVariantsEnum::FULL, BaseNormalizer::IS_EXPORT_NORMALIZER => true], $fullExportResult],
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
        $this->assertTrue($this->participantNormalizer->supportsNormalization(data: new User(), format: 'csv', context: [BaseNormalizer::IS_EXPORT_NORMALIZER => true]));
        $this->assertFalse($this->participantNormalizer->supportsNormalization(data: new User(), format: 'csv'));
        $this->assertFalse($this->participantNormalizer->supportsNormalization(data: new \stdClass(), format: 'csv', context: [BaseNormalizer::IS_EXPORT_NORMALIZER => true]));
    }
}
