<?php

namespace Capco\AppBundle\Command\Serializer;

use Capco\AppBundle\DTO\GoogleMapsAddress;
use Capco\AppBundle\Enum\ExportHeaders;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\GraphQL\Resolver\User\UserRolesTextResolver;
use Capco\AppBundle\Utils\Text;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Symfony\Contracts\Translation\TranslatorInterface;

class UserNormalizer extends BaseNormalizer
{
    public function __construct(
        private readonly UserRolesTextResolver $userRolesTextResolver,
        private readonly Connection $connection,
        TranslatorInterface $translator
    ) {
        parent::__construct(translator: $translator);
    }

    /**
     * @param array<string, mixed> $user
     * @param list<null|string>    $groupTitles
     *
     * @return array<string, null|string>
     */
    public function normalize(array $user, array $groupTitles): array
    {
        $roles = $this->connection->convertToPHPValue(value: $user['roles'], type: Types::ARRAY);
        $roles[] = UserRole::ROLE_USER;

        $transform = Text::htmlToString(...);

        $mappedGroupTitles = [];

        foreach ($groupTitles as $key => $value) {
            $mappedGroupTitles[$key] = $transform(str: $value);
        }

        $userArray = [
            self::EXPORT_PARTICIPANT_USER_ID => $user['id'],
            self::EXPORT_PARTICIPANT_USERNAME => isset($user['deleted_account_at']) || isset($user['anonymized_at'])
                ? $this->contributorNameResolver->anonymizedName()
                : $user['username'],
            self::EXPORT_PARTICIPANT_USER_EMAIL => $user['email'],
            self::EXPORT_PARTICIPANT_USER_IS_EMAIL_CONFIRMED => $this->getReadableBoolean(value: (bool) $user['email_confirmed']),
            self::EXPORT_PARTICIPANT_USER_ROLES_TEXT => $this->userRolesTextResolver->formatRoles(roles: array_unique(array: $roles)),
            self::EXPORT_PARTICIPANT_USER_CREATED_AT => $this->formatDate(date: $user['created_at']),
            self::EXPORT_PARTICIPANT_USER_UPDATED_AT => $this->formatDate(date: $user['updated_at']),
            self::EXPORT_PARTICIPANT_USER_LAST_LOGIN => $this->formatDate(date: $user['last_login']),
            self::EXPORT_PARTICIPANT_USER_ENABLED => $this->getReadableBoolean(value: (bool) $user['enabled']),
            self::EXPORT_PARTICIPANT_CONFIRMED_ACCOUNT_AT => $this->formatDate(date: $user['confirmed_account_at']),
            self::EXPORT_PARTICIPANT_USER_GROUPS => implode(separator: ', ', array: $mappedGroupTitles),
            self::EXPORT_PARTICIPANT_USER_LOCKED => $this->getReadableBoolean(value: (bool) $user['locked']),
            self::EXPORT_PARTICIPANT_GENDER => $user['gender'],
            self::EXPORT_PARTICIPANT_FIRSTNAME => $user['firstname'],
            self::EXPORT_PARTICIPANT_LASTNAME => $user['lastname'],
            ExportHeaders::EXPORT_PARTICIPANT_USAGE_FIRSTNAME => $user['usage_firstname'],
            ExportHeaders::EXPORT_PARTICIPANT_USAGE_LASTNAME => $user['usage_lastname'],
            self::EXPORT_PARTICIPANT_DATE_OF_BIRTH => $this->formatDate(date: $user['date_of_birth']),
            self::EXPORT_PARTICIPANT_WEBSITE_URL => $user['website_url'],
            self::EXPORT_PARTICIPANT_BIOGRAPHY => $user['biography'],
            self::EXPORT_PARTICIPANT_POSTAL_ADDRESS => $user['postal_address']
                ? GoogleMapsAddress::fromApi(response: $user['postal_address'])?->getFormatted()
                : null,
            self::EXPORT_PARTICIPANT_DELETED_ACCOUNT_AT => $this->formatDate(date: $user['deleted_account_at']),
            self::EXPORT_PARTICIPANT_FACEBOOK_ID => $user['facebook_id'],
            self::EXPORT_PARTICIPANT_TYPE => $user['user_type_name'],
            self::EXPORT_PARTICIPANT_CONSENT_INTERNAL_COMMUNICATION => $this->getReadableBoolean(value: (bool) $user['consent_internal_communication']),
            self::EXPORT_PARTICIPANT_CONSENT_EXTERNAL_COMMUNICATION => $this->getReadableBoolean(value: (bool) $user['consent_external_communication']),
            self::EXPORT_PARTICIPANT_IDENTIFICATION_CODE => $user['user_identification_code'],
        ];

        return $this->translateHeaders(array: $userArray);
    }

    private function formatDate(?string $date): ?string
    {
        return $this->getNullableDatetime(dateTime: $this->connection->convertToPHPValue(value: $date, type: Types::DATETIME_MUTABLE));
    }
}
