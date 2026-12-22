<?php

declare(strict_types=1);

namespace Capco\UserBundle\Security\Core\User;

final class SsoUsernameGenerator
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public function fromInitials(string $firstName, string $lastName): string
    {
        return strtoupper(string: $firstName[0] . $lastName[0]) . $this->suffix();
    }

    public function random(): string
    {
        return $this->randomLetter() . $this->randomLetter() . $this->suffix();
    }

    private function randomLetter(): string
    {
        return self::ALPHABET[random_int(min: 0, max: \strlen(string: self::ALPHABET) - 1)];
    }

    private function suffix(): string
    {
        return bin2hex(string: random_bytes(length: 2));
    }
}
