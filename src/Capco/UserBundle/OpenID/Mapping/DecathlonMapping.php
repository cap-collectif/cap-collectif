<?php

namespace Capco\UserBundle\OpenID\Mapping;

class DecathlonMapping implements MappingInterface
{
    /**
     * @return array<string, string>
     */
    public function getPaths(): array
    {
        return [
            'identifier' => 'sub',
            'email' => 'mail',
            'nickname' => 'displayName',
        ];
    }
}
