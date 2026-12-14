<?php

namespace Capco\AppBundle\Processor\District;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Notifier\GlobalDistrictFollowerNotifier;
use Capco\AppBundle\Repository\GlobalDistrictRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class GlobalDistrictNotificationProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly GlobalDistrictRepository $globalDistrictRepository,
        private readonly ProjectRepository $projectRepository,
        private readonly GlobalDistrictFollowerNotifier $notifier
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        $project = $this->projectRepository->find(id: $json['projectId']);
        if (!$project instanceof Project) {
            throw new \RuntimeException(message: 'Unable to find project with id : ' . $json['projectId']);
        }
        $district = $this->globalDistrictRepository->find(id: $json['globalDistrict']);
        if (!$district instanceof GlobalDistrict) {
            throw new \RuntimeException(message: 'Unable to find district with id : ' . $json['globalDistrict']);
        }

        $this->notifier->onNewProjectInDistrict(district: $district, project: $project);

        return true;
    }
}
