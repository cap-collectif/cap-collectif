<?php

namespace Capco\UserBundle\OpenID\Mapping;

class DijonMapping implements MappingInterface
{
    /**
     * @return array<string, string>
     */
    public function getPaths(): array
    {
        return [
            'identifier' => 'email',
            'email' => 'email',
        ];
    }
}
