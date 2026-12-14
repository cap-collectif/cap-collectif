<?php

namespace Capco\AppBundle\Command\Migrations;

use Capco\AppBundle\Repository\EventRepository;
use Capco\AppBundle\Utils\Map;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class MigrateEventAddressesToJsonAddressesCommand extends Command
{
    protected static $defaultName = 'capco:migrate:eventAddress-to-jsonAddress';

    public function __construct(
        private readonly Connection $connection,
        private readonly Map $map,
        private readonly EventRepository $eventRepository
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:migrate:eventAddress-to-jsonAddress')
            ->setDescription(description: 'Transform all event address to a jsonAddress.')
            ->addArgument(name: 'offset', mode: InputArgument::OPTIONAL, description: 'use this to set the offset')
            ->addArgument(name: 'limit', mode: InputArgument::OPTIONAL, description: 'use this to set the limit')
            ->addOption(
                name: 'all',
                shortcut: null,
                mode: InputArgument::OPTIONAL,
                description: 'use this if you want to migrate all address',
                default: false
            )
        ;
        $this->setHelp(
            help: 'To receive output in file use the native linux syntax as bin/console y:command > output.txt'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $offset = $input->getArgument(name: 'offset') ?: 0;
        $limit = $input->getArgument(name: 'limit') ?: 1000;
        $all = $input->getOption(name: 'all');
        $offset = $all ? 0 : $offset;

        $totalEvents = $all ? $this->eventRepository->countAllWithoutJsonAddress() : $limit;

        for ($i = 0; $i < $totalEvents; $i += $limit) {
            $events = $this->eventRepository->getEventsWithAddress(offset: $offset, limit: $limit);
            $this->migrate(events: $events, output: $output);
            $offset = $limit;
        }

        return 0;
    }

    private function migrate(array $events, OutputInterface $output): void
    {
        foreach ($events as $event) {
            $jsonAddress
                = !empty($event['lng']) && !empty($event['lat'])
                    ? $this->map->reverserGeocodingAddress(lat: $event['lat'], lng: $event['lng'])
                    : '';
            $similarity = $this->checkSimilarityAddressDiff(jsonAddress: $jsonAddress, output: $output, event: $event);

            if (!empty($jsonAddress) && $similarity) {
                $this->connection->update(
                    table: 'event',
                    data: [
                        'address_json' => $jsonAddress,
                        'similarity_of_new_address' => ($similarity['percLat'] + $similarity['percLng']) / 2,
                        'new_address_is_similar' => $similarity['newAddressIsSimilar'],
                    ],
                    criteria: ['id' => $event['id']]
                );
            }
        }
    }

    private function checkSimilarityAddressDiff($jsonAddress, OutputInterface $output, array $event)
    {
        $newLat = $this->getLatFromJson(jsonAddress: $jsonAddress);
        $newLng = $this->getLngFromJson(jsonAddress: $jsonAddress);

        if ($event['lng'] && $newLng && $event['lat'] && $newLat) {
            similar_text(string1: (string) $event['lng'], string2: $newLng, percent: $percLng);
            similar_text(string1: (string) $event['lng'], string2: $newLng, percent: $percLat);
            $similarity = ['percLat' => round(num: $percLat, precision: 2), 'percLng' => round(num: $percLng, precision: 2)];
            $similarity['newAddressIsSimilar'] = true;

            if ($percLng < 75) {
                $similarity['newAddressIsSimilar'] = false;
                $output->writeln(
                    messages: sprintf(
                        '<comment>the eventId %s with lng "%s" is only %s similar with new lng %s</comment>',
                        $event['id'],
                        $event['lng'],
                        round(num: $percLng, precision: 2) . '%',
                        $newLng
                    )
                );
            }
            if ($percLat < 75) {
                $similarity['newAddressIsSimilar'] = false;
                $output->writeln(
                    messages: sprintf(
                        '<comment>the eventId %s with lat "%s" is only %s similar with new lat %s</comment>',
                        $event['id'],
                        $event['lat'],
                        round(num: $percLat, precision: 2) . '%',
                        $newLat
                    )
                );
            }

            return $similarity;
        }
    }

    private function getLatFromJson($jsonAddress): ?string
    {
        if ($jsonAddress) {
            return json_decode(json: (string) $jsonAddress, associative: true)[0]['geometry']['location']['lat'];
        }

        return null;
    }

    private function getLngFromJson($jsonAddress): ?string
    {
        if ($jsonAddress) {
            return json_decode(json: (string) $jsonAddress, associative: true)[0]['geometry']['location']['lng'];
        }

        return null;
    }
}
