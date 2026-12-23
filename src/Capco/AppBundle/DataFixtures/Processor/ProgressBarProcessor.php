<?php

declare(strict_types=1);

namespace Capco\AppBundle\DataFixtures\Processor;

use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\OutputInterface;

final class ProgressBarProcessor
{
    private ?OutputInterface $output = null;
    private ?ProgressBar $progressBar = null;

    public function setOutput(OutputInterface $output): void
    {
        $this->output = $output;
    }

    public function start(int $count): void
    {
        if (null === $this->output) {
            return;
        }

        $this->progressBar = new ProgressBar(output: $this->output, max: 2 * $count);
        $this->progressBar->setFormat(format: ' %current%/%max% -- %message%');
        $this->progressBar->setMessage(message: 'Loading fixtures');
        $this->progressBar->start();
    }

    public function advance(string $phase, object $object): void
    {
        $this->progressBar?->setMessage(message: $phase . ' <info>' . $object::class . '</info>');
        $this->progressBar?->advance();
    }

    public function finish(): void
    {
        $this->progressBar?->finish();
        $this->progressBar = null;
    }
}
