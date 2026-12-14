<?php

namespace Capco\AppBundle\PublicApi;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;

final class InternalGraphQLBasicRequestMatcher implements RequestMatcherInterface
{
    public function matches(Request $request): bool
    {
        return '/graphql/internal' === $request->getPathInfo()
            && 0 === stripos(haystack: (string) $request->headers->get(key: 'Authorization', default: ''), needle: 'Basic ');
    }
}
