<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class UserTypeExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [new TwigFunction(name: 'user_type_list', callable: [UserTypeRuntime::class, 'getUserTypes'])];
    }
}
