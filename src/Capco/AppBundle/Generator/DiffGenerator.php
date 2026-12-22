<?php

namespace Capco\AppBundle\Generator;

use Capco\AppBundle\Entity\OpinionModal;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Model\HasDiffInterface;
use Caxy\HtmlDiff\HtmlDiff;
use Caxy\HtmlDiff\HtmlDiffConfig;

class DiffGenerator
{
    public function __construct(private readonly string $cacheDir) {}

    public function generate(HasDiffInterface $entity): bool
    {
        if ($entity instanceof OpinionVersion) {
            $before = $entity->getParent()->getBody();
            $after = $entity->getBody();
        } elseif ($entity instanceof OpinionModal) {
            $before = $entity->getBefore();
            $after = $entity->getAfter();
        } else {
            return false;
        }

        $diff = HtmlDiff::create(
            oldText: html_entity_decode(string: (string) $before),
            newText: html_entity_decode(string: (string) $after),
            config: HtmlDiffConfig::create()->setPurifierCacheLocation(purifierCacheLocation: $this->cacheDir)
        );
        $entity->setDiff(diff: $diff->build());

        return true;
    }
}
