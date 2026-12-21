<?php

namespace Capco\UserBundle\Util;

class TokenGenerator
{
    public function generateToken(): string
    {
        return rtrim(string: strtr(string: base64_encode(string: random_bytes(length: 32)), from: '+/', to: '-_'), characters: '=');
    }
}
