<?php

namespace Capco\AppBundle\Processor;

use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\Notifier\ReportNotifier;
use Capco\AppBundle\Repository\ReportingRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class ReportProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly ReportNotifier $notifier,
        private readonly ReportingRepository $repository
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);

        $report = $this->getReport(json: $json);
        if (!$report) {
            return false;
        }

        $this->notifier->onCreate(report: $report);

        return true;
    }

    private function getReport(array $json): ?Reporting
    {
        return $this->repository->find(id: $json['reportingId']);
    }
}
