<?php

namespace Capco\Tests\FeatureFlags;

use Capco\AppBundle\Toggle\EnvironmentPresets;
use Capco\AppBundle\Toggle\Manager;
use Predis\Client;
use Qandidate\Toggle\Toggle;
use Qandidate\Toggle\ToggleCollection\PredisCollection;

final class FeatureFlagsResetter
{
    /** @param array<string, mixed> $overrides */
    public function reset(array $overrides = []): int
    {
        $states = array_fill_keys(keys: Manager::$toggles, value: false);
        foreach (EnvironmentPresets::TEST as $flagName) {
            $states[$flagName] = true;
        }
        foreach ($overrides as $flagName => $active) {
            if (!\array_key_exists(key: $flagName, array: $states) || !\is_bool(value: $active)) {
                throw new \InvalidArgumentException(message: sprintf('Unknown feature flag or non-boolean value: %s.', $flagName));
            }
            $states[$flagName] = $active;
        }

        $redis = new Client(parameters: sprintf(
            'tcp://%s:%s',
            getenv(name: 'SYMFONY_REDIS_HOST') ?: '127.0.0.1',
            getenv(name: 'SYMFONY_REDIS_PORT') ?: '6379'
        ));
        $collection = new PredisCollection(namespace: 'testfeature_toggle', client: $redis);
        $values = [];
        foreach ($states as $flagName => $active) {
            $toggle = new Toggle(name: $flagName, conditions: []);
            if ($active) {
                $toggle->activate(status: Toggle::ALWAYS_ACTIVE);
            } else {
                $toggle->deactivate();
            }
            // Use Qandidate's persisted format, restricted to the test flag namespace.
            $values[$collection->getNamespace() . '__TOGGLE__' . $flagName] = serialize(value: $toggle);
        }

        // One atomic write: requests cannot observe the intermediate disabled preset.
        $redis->mset($values);

        return \count(value: $states);
    }
}
