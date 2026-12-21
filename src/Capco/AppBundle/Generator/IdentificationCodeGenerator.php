<?php

namespace Capco\AppBundle\Generator;

class IdentificationCodeGenerator
{
    /**
     * @return list<string>
     */
    public static function generateArrayOfCodes(
        int $count,
        ?int $maxLength = null,
        ?array $alreadyExistingCodes = null
    ): array {
        $codes = [];
        for ($i = 0; $i < $count; ++$i) {
            $codes[] = self::generateAvailableCode(oldCodes1: $codes, oldCodes2: $alreadyExistingCodes, maxLength: $maxLength);
        }

        return $codes;
    }

    private static function generateAvailableCode(
        array $oldCodes1,
        ?array $oldCodes2 = null,
        ?int $maxLength = null
    ): string {
        do {
            $code = self::generateCode(maxLength: $maxLength);
        } while (self::isCodeTaken(newCode: $code, oldCodes1: $oldCodes1, oldCodes2: $oldCodes2));

        return $code;
    }

    private static function generateCode(?int $maxLength = null): string
    {
        $code = strtoupper(string: md5(string: uniqid(prefix: mt_rand(), more_entropy: true)));
        if ($maxLength && $maxLength > 0) {
            $code = substr(string: $code, offset: 0, length: $maxLength);
        }

        return $code;
    }

    private static function isCodeTaken(
        string $newCode,
        array $oldCodes1,
        ?array $oldCodes2 = null
    ): bool {
        return \in_array(needle: $newCode, haystack: $oldCodes1) || ($oldCodes2 && \in_array(needle: $newCode, haystack: $oldCodes2));
    }
}
