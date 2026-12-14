<?php

namespace Capco\AppBundle\GraphQL;

use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionBuilder as ParentBuilder;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

final class ConnectionBuilder implements ConnectionBuilderInterface
{
    public static function empty(array $extraFields = []): ConnectionInterface
    {
        $connectionBuilder = new ParentBuilder();
        $emptyConnection = $connectionBuilder->connectionFromArray(data: [], args: new Argument(rawArguments: []));
        if ($extraFields) {
            $edges = $emptyConnection->getEdges();
            $emptyConnection = new ExtraFieldsConnection(
                edges: \is_array(value: $edges) ? $edges : iterator_to_array(iterator: $edges, preserve_keys: false),
                pageInfo: $emptyConnection->getPageInfo()
            );
        }
        $emptyConnection->setTotalCount(totalCount: 0);

        foreach ($extraFields as $key => $value) {
            $emptyConnection->{$key} = $value;
        }

        return $emptyConnection;
    }

    public function connectionFromArray(array $array, ?Argument $args = null): ConnectionInterface
    {
        $connectionBuilder = new ParentBuilder();

        return $connectionBuilder->connectionFromArray(data: $array, args: $args ?: []);
    }

    public static function offsetToCursor(int $offset): string
    {
        return base64_encode(string: ParentBuilder::PREFIX . $offset);
    }
}
