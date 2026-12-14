<?php

namespace Capco\UserBundle\Util;

class TokenGenerator
{
    public function generateToken(): string
    {
        return rtrim(string: strtr(base64_encode(string: random_bytes(length: 32)), '+/', '-_'), characters: '=');
    }
}
