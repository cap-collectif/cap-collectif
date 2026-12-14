<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Resolver\HighlightedContentResolver;
use Sonata\AdminBundle\Admin\BreadcrumbsBuilderInterface;
use Sonata\AdminBundle\Admin\Pool;

class HighlightedContentController extends PositionableController
{
    public function __construct(
        BreadcrumbsBuilderInterface $breadcrumbsBuilder,
        Pool $pool,
        private readonly HighlightedContentResolver $resolver
    ) {
        parent::__construct(resolverName: HighlightedContentResolver::class, breadcrumbsBuilder: $breadcrumbsBuilder, pool: $pool);
    }

    protected function move($object, $relativePosition, $resolver = null)
    {
        parent::move(object: $object, relativePosition: $relativePosition, resolver: $this->resolver);
    }
}
