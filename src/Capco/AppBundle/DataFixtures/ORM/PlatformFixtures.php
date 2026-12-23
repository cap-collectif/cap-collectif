<?php

declare(strict_types=1);

namespace Capco\AppBundle\DataFixtures\ORM;

use Capco\AppBundle\DataFixtures\Processor\MediaProcessor;
use Capco\AppBundle\DataFixtures\Processor\ProgressBarProcessor;
use Capco\AppBundle\Faker\AddressProvider;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ObjectManager;
use Faker\Generator;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * Loads one fixture group using Doctrine's reference repository.
 *
 * Each fixture creates an object, yields it once, then sets its properties.
 * The pause lets us register the instance before either side of a circular
 * relationship tries to retrieve it. Both sides share the same PHP object.
 *
 * See doc/fixtures.md for a walkthrough of the two yields and persistence order.
 */
abstract class PlatformFixtures extends Fixture implements FixtureGroupInterface
{
    /**
     * Generators that have yet to run their setters. An object can already
     * be registered with Doctrine while its generator is still pending.
     *
     * @var array<string, \Generator<int, object>>
     */
    private array $pending = [];

    public function __construct(
        public readonly ParameterBagInterface $parameters,
        public readonly Generator $faker,
        private readonly AddressProvider $addressProvider,
        private readonly MediaProcessor $media,
        private readonly ProgressBarProcessor $progress
    ) {}

    public function load(ObjectManager $manager): void
    {
        if (!$manager instanceof EntityManagerInterface) {
            throw new \LogicException(message: 'Platform fixtures require Doctrine ORM.');
        }

        $objects = $this->build();
        $this->progress->start(count: \count(value: $objects));
        $generators = [];
        $factory = $manager->getMetadataFactory();

        try {
            // A cascade can persist a related object before we reach its own
            // entry in the loop. Configure every affected class up front so
            // the first persist already respects explicit fixture IDs.
            foreach ($objects as $object) {
                $class = $object::class;
                if (isset($generators[$class]) || $factory->isTransient(className: $class)) {
                    continue;
                }

                $metadata = $manager->getClassMetadata(className: $class);
                if ($metadata->usesIdGenerator() && [] !== $metadata->getIdentifierValues(entity: $object)) {
                    $generators[$class] = [$metadata->generatorType, $metadata->idGenerator];
                    $metadata->setIdGeneratorType(generatorType: ClassMetadata::GENERATOR_TYPE_CUSTOM);
                    $metadata->setIdGenerator(generator: new FixtureIdGenerator(generator: $metadata->idGenerator));
                }
            }

            foreach ($objects as $id => $object) {
                $this->progress->advance(phase: 'Preparing', object: $object);
                $this->media->preProcess(id: $id, object: $object);
                if (!$factory->isTransient(className: $object::class)) {
                    $manager->persist($object);
                }
            }
            $manager->flush();
        } finally {
            // Metadata is shared by the entity manager, even if the flush fails.
            foreach ($generators as $class => [$type, $generator]) {
                $metadata = $manager->getClassMetadata(className: $class);
                $metadata->setIdGeneratorType(generatorType: $type);
                $metadata->setIdGenerator(generator: $generator);
            }
        }

        foreach ($objects as $id => $object) {
            $this->media->postProcess(id: $id, object: $object);
            $this->progress->advance(phase: 'Finishing', object: $object);
        }
    }

    /**
     * Build the group in memory. A constructor can request another fixture
     * during registration, so collect every generator before starting any.
     *
     * @return array<string, object> Objects keyed by fixture name in persistence order
     */
    public function build(): array
    {
        $directory = ucfirst(string: static::getGroups()[0]);
        $path = $this->parameters->get(name: 'kernel.project_dir') . "/fixtures/{$directory}/fixtures.php";
        $this->faker->addProvider(provider: $this->addressProvider);
        $this->faker->seed(seed: 1);

        try {
            foreach (require $path as $name => $create) {
                if (isset($this->pending[$name]) || $this->hasReference(name: $name)) {
                    throw new \LogicException(message: "Duplicate fixture {$name}.");
                }
                $this->pending[$name] = $create($this);
            }

            // First pass: advance each generator to its yield and register the object.
            $names = array_keys(array: $this->pending);
            foreach ($names as $name) {
                $this->register(name: $name);
            }
            // Second pass: finish any fixtures that dependencies have not already resolved.
            foreach (array_keys(array: $this->pending) as $name) {
                $this->getReference(name: $name);
            }

            // Keep this group's objects in the order Doctrine registered them.
            $objects = array_intersect_key(
                $this->referenceRepository->getReferences(),
                array_flip(array: $names),
            );

            // Reverse registration order reproduces Alice's persistence order.
            // Changing it can shift generated IDs and slug suffixes in API snapshots.
            return array_reverse(array: $objects, preserve_keys: true);
        } finally {
            $this->pending = [];
        }
    }

    /**
     * Resolve dependencies on demand. A reference back to an object currently
     * running its setters may return a partially initialized instance.
     *
     * @template T of object
     *
     * @param null|class-string<T> $class
     * @param string               $name
     *
     * @return ($class is null ? object : T)
     */
    public function getReference($name, ?string $class = null): object
    {
        if (isset($this->pending[$name])) {
            $this->register(name: $name);
            $fixture = $this->pending[$name];
            // Remove A before next() runs its setters. If A requests B and B
            // requests A, the second lookup must go straight to Doctrine.
            // PHP cannot resume A's generator while it is already running.
            unset($this->pending[$name]);
            $fixture->next();
        }

        $object = parent::getReference(name: $name);
        if (null !== $class && !$object instanceof $class) {
            throw new \LogicException(message: "Fixture {$name} must be an instance of {$class}.");
        }

        return $object;
    }

    private function register(string $name): void
    {
        // current() runs the constructor and stops at yield. A constructor
        // dependency may already have registered this name ahead of the loop.
        if (isset($this->pending[$name]) && !$this->hasReference(name: $name)) {
            $this->addReference(name: $name, object: $this->pending[$name]->current());
        }
    }
}
