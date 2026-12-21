<?php

declare(strict_types=1);

namespace Capco\AppBundle\Utils;

use Symfony\Component\HttpFoundation\Request;

final class RequestParameter
{
    /** Preserve the legacy lookup order, including explicit nulls and array values. */
    public static function get(Request $request, string $key, mixed $default = null): mixed
    {
        foreach ([$request->attributes, $request->query, $request->request] as $parameters) {
            if ($parameters->has(key: $key)) {
                return $parameters->all()[$key];
            }
        }

        return $default;
    }
}
