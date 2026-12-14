<?php

namespace Capco\Tests\UnitTests\PhpStyle\Fixture;

use function array_map as map_array;

final class Exporter
{
    public function __construct(string $filename) {}

    public function export(string $project, bool $includeDrafts = false): void {}

    public static function connect(string $name): void {}

    /** @no-named-arguments */
    public function legacy(string $name): void {}
}

function run(Exporter $service, ?Exporter $optional, array $args): void
{
    $exporter = new Exporter('file.csv');
    $service->export('project-a', true);
    $optional?->export('project-a');
    Exporter::connect('name');
    $service->export('project-a', includeDrafts: true);
    strlen('name');
    $transform = static fn (string $value): string => $value;
    $transform('name');
    strlen(string: 'name');
    $service->export(project: 'project-a', includeDrafts: true);
    $service->export(...$args);
    $service->export('project-a', ...$args);
    $service->legacy('name');
    $reference = strlen(...);
    sprintf('%s', 'name');
    map_array(callback: $transform, array: ['a']);
    \ARRAY_MAP(callback: $transform, array: ['a']);
    array_filter(array: ['a']);
    $mapping = array_map(...);
}

namespace Capco\Tests\UnitTests\PhpStyle\Fixture\Shadowed;

function array_map(array $value): array
{
    return $value;
}

array_map(value: []);

function doctrineCalls(\Doctrine\Persistence\ObjectManager $manager, \Doctrine\Common\Collections\Collection $collection, object $entity): void
{
    $manager->persist($entity);
    $manager->getRepository(Exporter::class);
    $manager->remove($entity);
    $manager->detach($entity);
    $manager->refresh($entity);
    $manager->contains($entity);
    $collection->add($entity);
    $manager->find(Exporter::class, 'id');
}
