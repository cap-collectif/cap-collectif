<?php

namespace Capco\AppBundle\GraphQL;

use Overblog\GraphQLBundle\Request\Executor;
use Overblog\GraphQLBundle\Resolver\TypeResolver;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\Filesystem\Filesystem;

final class SchemaTypeAliasIndex
{
    public const FILE = __DIR__ . '/__generated__/schema-type-aliases.php';

    public function __construct(
        private readonly Executor $executor,
        private readonly TypeResolver $resolver
    ) {}

    public function onConsoleTerminate(ConsoleTerminateEvent $event): void
    {
        if ('graphql:compile' !== $event->getCommand()?->getName() || 0 !== $event->getExitCode()) {
            return;
        }

        $index = [];
        foreach ($this->executor->getSchemasNames() as $schemaName) {
            $index[$schemaName] = [];
            foreach ($this->executor->getSchema(name: $schemaName)->getTypeMap() as $name => $type) {
                // Only index reachable types that would take Overblog's full-schema fallback.
                if (!$this->resolver->hasSolution(id: $name) && $this->resolver->getSolution(id: $type::class) === $type) {
                    $index[$schemaName][$name] = $type::class;
                }
            }
            ksort(array: $index[$schemaName]);
        }

        (new Filesystem())->dumpFile(filename: self::FILE, content: "<?php\n\nreturn " . var_export(value: $index, return: true) . ";\n");
    }
}
