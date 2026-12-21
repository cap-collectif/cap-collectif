<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Toggle\EnvironmentPresets;
use Capco\AppBundle\Toggle\Manager;
use Capco\Tests\FeatureFlags\FeatureFlagsResetter;
use PHPUnit\Framework\TestCase;
use Predis\Client;
use Qandidate\Toggle\Toggle;
use Qandidate\Toggle\ToggleCollection\PredisCollection;
use Symfony\Component\Process\Process;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the real helper CLI and Redis state, restoring the flags after each test.
 */
class TestFeatureFlagsResetterTest extends TestCase
{
    private Client $redis;

    /** @var array<string, null|string> */
    private array $initialValues = [];
    private string $unrelatedKey;

    protected function setUp(): void
    {
        $host = getenv(name: 'SYMFONY_REDIS_HOST') ?: '127.0.0.1';
        $port = getenv(name: 'SYMFONY_REDIS_PORT') ?: '6379';
        $this->redis = new Client(parameters: sprintf('tcp://%s:%s', $host, $port));
        foreach (Manager::$toggles as $name) {
            $key = 'testfeature_toggle__TOGGLE__' . $name;
            $this->initialValues[$key] = $this->redis->get($key);
        }
        $this->unrelatedKey = 'devfeature_toggle__TOGGLE__resetter_test_' . bin2hex(string: random_bytes(length: 8));
        $this->redis->set($this->unrelatedKey, 'unchanged');
    }

    protected function tearDown(): void
    {
        foreach ($this->initialValues as $key => $value) {
            if (null === $value) {
                $this->redis->del([$key]);
            } else {
                $this->redis->set($key, $value);
            }
        }
        $this->redis->del([$this->unrelatedKey]);
        parent::tearDown();
    }

    public function testNoArgumentsRestoresThePresetAfterDirtyFlags(): void
    {
        $this->runHelper(overrides: '{"calendar":false,"shield_mode":true}')->mustRun();
        $this->runHelper()->mustRun();
        $this->assertPreset(overrides: []);
    }

    public function testBooleanOverridesAndUnrelatedKeys(): void
    {
        $this->runHelper(overrides: '{"calendar":false,"shield_mode":true}')->mustRun();
        $this->assertPreset(overrides: ['calendar' => false, 'shield_mode' => true]);
        self::assertSame('unchanged', $this->redis->get($this->unrelatedKey));
    }

    public function testDirectResetAndCliPersistIdenticalFlags(): void
    {
        $count = (new FeatureFlagsResetter())->reset(overrides: ['calendar' => false, 'shield_mode' => true]);
        self::assertSame(\count(value: Manager::$toggles), $count);
        $this->assertPreset(overrides: ['calendar' => false, 'shield_mode' => true]);
        $directValues = $this->redis->mget(array_keys(array: $this->initialValues));

        $this->runHelper(overrides: '{"calendar":false,"shield_mode":true}')->mustRun();

        self::assertSame($directValues, $this->redis->mget(array_keys(array: $this->initialValues)));
        self::assertSame('unchanged', $this->redis->get($this->unrelatedKey));
    }

    /**
     * @dataProvider invalidDirectOverrides
     *
     * @param array<string, mixed> $overrides
     */
    public function testInvalidDirectOverridesDoNotChangeAnyFlag(array $overrides): void
    {
        $resetter = new FeatureFlagsResetter();
        $resetter->reset(overrides: ['calendar' => false]);
        $before = $this->redis->mget(array_keys(array: $this->initialValues));

        try {
            $resetter->reset(overrides: $overrides);
            self::fail('Invalid feature flag overrides must be rejected.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('Unknown feature flag or non-boolean value:', $exception->getMessage());
        }

        self::assertSame($before, $this->redis->mget(array_keys(array: $this->initialValues)));
        self::assertSame('unchanged', $this->redis->get($this->unrelatedKey));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidDirectOverrides(): iterable
    {
        yield 'unknown flag after a valid override' => [['calendar' => true, 'unknown_test_flag' => false]];

        yield 'non-boolean value after a valid override' => [['calendar' => true, 'shield_mode' => 'false']];
    }

    /** @dataProvider invalidOverrides */
    public function testInvalidInputDoesNotChangeAnyFlag(string $overrides): void
    {
        $this->runHelper(overrides: '{"calendar":false}')->mustRun();
        $process = $this->runHelper(overrides: $overrides);
        $process->run();
        self::assertFalse($process->isSuccessful());
        $this->assertPreset(overrides: ['calendar' => false]);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidOverrides(): iterable
    {
        yield 'malformed JSON' => ['{'];

        yield 'array instead of object' => ['[]'];

        yield 'unknown flag after a valid override' => ['{"calendar":true,"unknown_test_flag":false}'];

        yield 'non-boolean value' => ['{"calendar":"false"}'];
    }

    private function runHelper(?string $overrides = null): Process
    {
        $root = __DIR__ . '/../..';
        $arguments = [\PHP_BINARY, $root . '/features/graphql-api/feature-flags-resetter.php'];
        if (null !== $overrides) {
            $arguments[] = $overrides;
        }

        return new Process(command: $arguments, cwd: $root);
    }

    /** @param array<string, bool> $overrides */
    private function assertPreset(array $overrides): void
    {
        $collection = new PredisCollection(namespace: 'testfeature_toggle', client: $this->redis);
        foreach (Manager::$toggles as $name) {
            $active = $overrides[$name] ?? \in_array(needle: $name, haystack: EnvironmentPresets::TEST, strict: true);
            $toggle = $collection->get(name: $name);
            self::assertNotNull($toggle, $name);
            self::assertSame($active ? Toggle::ALWAYS_ACTIVE : Toggle::INACTIVE, $toggle->getStatus(), $name);
        }
    }
}
