<?php

namespace Capco\UserBundle\OpenID\Mapping;

class OccitanieMapping implements MappingInterface
{
    /**
     * @return array<string, string>
     */
    public function getPaths(): array
    {
        return [
            'identifier' => 'sub',
            'email' => 'email',
            'nickname' => 'preferred_username',
            'firstname' => 'given_name',
            'lastname' => 'family_name',
        ];
    }
}
