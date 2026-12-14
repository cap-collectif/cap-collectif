<?php

namespace Capco\AdminBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class VarsExtension extends AbstractExtension
{
    /**
     * @return array
     */
    public function getFunctions()
    {
        return [new TwigFunction(name: 'json_decode', callable: 'json_decode')];
    }
}
