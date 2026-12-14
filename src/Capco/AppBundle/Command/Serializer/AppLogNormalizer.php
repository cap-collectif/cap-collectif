<?php

namespace Capco\AppBundle\Command\Serializer;

use Capco\AppBundle\Entity\AppLog;
use Capco\AppBundle\Enum\LogActionType;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class AppLogNormalizer extends BaseNormalizer implements NormalizerInterface
{
    public function __construct(TranslatorInterface $translator)
    {
        parent::__construct(translator: $translator);
    }

    /**
     * @param array<string, string> $context
     */
    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return isset($context[self::IS_EXPORT_NORMALIZER]) && $data instanceof AppLog;
    }

    /**
     * @param mixed $object
     *
     * @return string[]
     */
    public function normalize($object, ?string $format = null, array $context = []): array
    {
        if (!$object instanceof AppLog) {
            throw new \InvalidArgumentException(message: sprintf('The object must be an instance of "%s".', AppLog::class));
        }

        $logs = [
            self::EXPORT_APP_LOG_CREATED_AT => $this->getNullableDatetime(dateTime: $object->getCreatedAt()),
            self::EXPORT_APP_LOG_USER_USERNAME => $this->contributorNameResolver->resolveUsername(contributor: $object->getUser()),
            self::EXPORT_APP_LOG_USER_EMAIL => $object->getUser()->getEmail(),
            self::EXPORT_APP_LOG_IP => $object->getIp(),
            self::EXPORT_APP_LOG_ACTION_TYPE => $this->translator->trans(id: LogActionType::getTranslationKey(type: $object->getActionType())),
            self::EXPORT_APP_LOG_DESCRIPTION => $object->getDescription(),
        ];

        return $this->translateHeaders(array: $logs);
    }
}
