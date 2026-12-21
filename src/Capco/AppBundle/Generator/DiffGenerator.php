<?php

namespace Capco\AppBundle\Generator;

use Capco\AppBundle\Entity\OpinionModal;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Model\HasDiffInterface;
use Caxy\HtmlDiffBundle\Service\HtmlDiffService;

class DiffGenerator
{
    public function __construct(
        protected HtmlDiffService $diffService
    ) {}

    /**
     * @return bool
     */
    public function generate(HasDiffInterface $entity)
    {
        if ($entity instanceof OpinionVersion) {
            $oldText = html_entity_decode(string: (string) $entity->getParent()->getBody());
            $newText = html_entity_decode(string: (string) $entity->getBody());
            $diff = $this->diffService->diff(oldText: $oldText, newText: $newText);
            $entity->setDiff(diff: $diff);

            return true;
        }

        if ($entity instanceof OpinionModal) {
            $oldText = html_entity_decode(string: (string) $entity->getBefore());
            $newText = html_entity_decode(string: (string) $entity->getAfter());
            $diff = $this->diffService->diff(oldText: $oldText, newText: $newText);
            $entity->setDiff(diff: $diff);

            return true;
        }

        return false;
    }
}
