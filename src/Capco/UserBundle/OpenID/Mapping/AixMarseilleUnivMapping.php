<?php

namespace Capco\UserBundle\OpenID\Mapping;

class AixMarseilleUnivMapping implements MappingInterface
{
    /**
     * @return array<string, string>
     */
    public function getPaths(): array
    {
        return [
            'identifier' => 'sub',
            'email' => 'email',
            'nickname' => 'nickname',
        ];
    }
}
