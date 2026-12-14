<?php

namespace Capco\AppBundle;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\HttpKernel\KernelInterface;

class CapcoApplication extends Application
{
    public function __construct(KernelInterface $kernel)
    {
        parent::__construct(kernel: $kernel);

        $inputDefinition = $this->getDefinition();
        $inputDefinition->addOption(
            option: new InputOption(name: '--instance', shortcut: '-i', mode: InputOption::VALUE_REQUIRED, description: 'The instance name.')
        );
    }
}
