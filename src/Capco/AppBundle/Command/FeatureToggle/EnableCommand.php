<?php

namespace Capco\AppBundle\Command\FeatureToggle;

use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

class EnableCommand extends Command
{
    private const SPECIFIC_FEATURE_LIST_FOLDER = '/src/Capco/AppBundle/Command/FeatureToggle/FeatureList/';
    private int $activated = 0;
    private int $deactivated = 0;

    public function __construct(
        private readonly Manager $toggleManager,
        private readonly KernelInterface $kernel
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName(name: 'capco:toggle:enable')
            ->setDescription(description: 'Enable a given feature toggle')
            ->addArgument(name: 'toggle', mode: InputArgument::OPTIONAL, description: 'A feature toggle name to activate')
            ->addOption(name: 'all')
            ->addOption(name: 'minimum')
            ->addOption(name: 'file', shortcut: 'f', mode: InputArgument::OPTIONAL, description: 'A file containing a list of feature toggles to activate. Located in ./FeatureList Ex: --file=uber')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle(input: $input, output: $output);
        $inputToggle = $input->getArgument(name: 'toggle');
        $all = $input->getOption(name: 'all');
        $minimum = $input->getOption(name: 'minimum');
        $fileName = \is_string(value: $input->getOption(name: 'file')) ? $input->getOption(name: 'file') : null;

        if ($all && 'dev' === $this->kernel->getEnvironment()) {
            $this->toggleManager->activateAll();
            $this->toggleManager->deactivate(name: Manager::shield_mode);
            $this->toggleManager->deactivate(name: Manager::graphql_introspection);
            $this->toggleManager->deactivate(name: Manager::graphql_query_analytics);
            $this->toggleManager->deactivate(name: Manager::developer_documentation);
            $this->toggleManager->deactivate(name: Manager::sso_by_pass_auth);
            $style->success(message: 'All feature toggles are now enabled for dev environment.');

            return 0;
        }

        if ($fileName) {
            $this->toggleManager->deactivateAll();

            return $this->activateSpecificFeatures(fileName: $fileName, output: $output, style: $style);
        }

        if ($minimum && 'test' === $this->kernel->getEnvironment()) {
            $this->toggleTestFeatures();
            $style->success(message: $this->activated . ' feature toggles have been enabled for test environment.');
            $style->success(message: $this->deactivated . ' feature toggles have been disabled for test environment.');

            return 0;
        }

        if (!$this->toggleManager->exists(name: $inputToggle)) {
            $style->error(message: $inputToggle . ' feature toggle doesn\'t exist...');

            return 1;
        }

        if (!$this->toggleManager->isActive(name: $inputToggle)) {
            $this->toggleManager->activate(name: $inputToggle);
            $style->success(message: $inputToggle . ' feature toggle is now enabled!');

            return 0;
        }

        $style->warning(message: $inputToggle . ' feature toggle is already active!');

        return 0;
    }

    /**
     * @return array<array<string, bool|string>>
     */
    private function readTestSnapshotFeatures()
    {
        $filePath = $this->kernel->getProjectDir() . '/features/graphql-api/internal/Query/__snapshots__/Query_featureFlags.js.snap';
        $fileContent = $this->errorHandlingFileReading(filePath: $filePath);
        $pattern = '/"featureFlags": Array \[.*?\],/s';
        preg_match(pattern: $pattern, subject: $fileContent, matches: $matches);

        if (!isset($matches[0])) {
            throw new \Exception(message: 'Could not find featureFlags in file ' . $filePath);
        }

        $featureFlagsLine = $matches[0];
        $flagStart = strpos(haystack: $featureFlagsLine, needle: '[');

        if (!$flagStart) {
            throw new \Exception(message: 'Could not find featureFlags in file ' . $filePath);
        }

        $cleanedString = trim(string: substr(string: $featureFlagsLine, offset: $flagStart));

        if (!$cleanedString) {
            throw new \Exception(message: 'Could not find featureFlags in file ' . $filePath);
        }

        $cleanedString = $this->errorHandlingPregReplace(pattern: '/Object\s\{/', replacement: '{', subject: $cleanedString);
        $cleanedString = $this->errorHandlingPregReplace(pattern: '/",\n\s+}/', replacement: '"}', subject: $cleanedString);
        $cleanedString = $this->errorHandlingPregReplace(pattern: '/,\n\s+\],/', replacement: ']', subject: $cleanedString);

        $features = json_decode(json: $cleanedString, associative: true);

        if (!\is_array(value: $features)) {
            throw new \Exception(message: 'Could not decode featureFlags in file ' . $filePath);
        }

        foreach ($features as $feature) {
            if (!\is_array(value: $feature)) {
                throw new \Exception(message: 'Could not decode featureFlags in file ' . $filePath);
            }

            foreach ($feature as $key => $value) {
                if (!\is_string(value: $key) || (!\is_string(value: $value) && !\is_bool(value: $value))) {
                    throw new \Exception(message: 'Could not decode featureFlags in file ' . $filePath);
                }
            }
        }

        // @var array<array<string,string|bool>> $features
        return $features;
    }

    private function errorHandlingFileReading(string $filePath): string
    {
        $fileHandle = fopen(filename: $filePath, mode: 'r');
        if (!$fileHandle || !filesize(filename: $filePath)) {
            throw new \Exception(message: 'Could not open file ' . $filePath);
        }

        $fileContent = fread(stream: $fileHandle, length: filesize(filename: $filePath));

        if (!$fileContent) {
            throw new \Exception(message: 'Could not read file ' . $filePath);
        }

        fclose(stream: $fileHandle);

        return $fileContent;
    }

    private function errorHandlingPregReplace(string $pattern, string $replacement, string $subject): string
    {
        $result = preg_replace(pattern: $pattern, replacement: $replacement, subject: $subject);
        if (null === $result) {
            throw new \Exception(message: 'Could not replace ' . $pattern . ' with ' . $replacement . ' in ' . $subject);
        }

        return $result;
    }

    private function activateSpecificFeatures(string $fileName, OutputInterface $output, SymfonyStyle $style): int
    {
        if (!str_ends_with(haystack: $fileName, needle: '.json')) {
            $fileName .= '.json';
        }

        $fs = new Filesystem();
        $file = $this->kernel->getProjectDir() . self::SPECIFIC_FEATURE_LIST_FOLDER . $fileName;
        if (!$fs->exists(files: $file)) {
            $output->writeln(messages: '<error>File ' . $file . ' does not exist.</error>');

            return 1;
        }

        $featuresToActivate = json_decode(json: $this->errorHandlingFileReading(filePath: $file), associative: true);
        if (!\is_array(value: $featuresToActivate)) {
            throw new \Exception(message: 'Could not decode json from file ' . $file);
        }

        foreach (array_keys(array: $featuresToActivate) as $flagName) {
            $this->toggleManager->activate(name: $flagName);
        }
        $number = \count(value: $featuresToActivate);

        $style->success(message: "All {$number} feature toggles from {$file} are now enabled for this environment.");

        return 1;
    }

    private function toggleTestFeatures(): void
    {
        $featureFlags = $this->readTestSnapshotFeatures();

        foreach ($featureFlags as $flag) {
            if (true === $flag['enabled']) {
                $this->toggleManager->activate(name: $flag['type']);
                ++$this->activated;
            } else {
                $this->toggleManager->deactivate(name: $flag['type']);
                ++$this->deactivated;
            }
        }
    }
}
