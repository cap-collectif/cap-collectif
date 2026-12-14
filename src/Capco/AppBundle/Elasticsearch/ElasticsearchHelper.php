<?php

namespace Capco\AppBundle\Elasticsearch;

use Elastica\Query;
use Symfony\Component\Yaml\Dumper;

final class ElasticsearchHelper
{
    /**
     * return executed ES query as json or yaml.
     */
    public static function debugQuery(Query $query, bool $asYaml = false): ?string
    {
        $debug = $query->hasParam(key: 'sort')
            ? ['query' => $query->getQuery()->toArray(), 'sort' => $query->getParam(key: 'sort')]
            : ['query' => $query->getQuery()->toArray()];

        if (false === $asYaml) {
            return json_encode(value: $debug, flags: \JSON_PRETTY_PRINT);
        }

        $dumper = new Dumper();

        return $dumper->dump(input: $debug, inline: 100);
    }
}
