<?php

namespace Capco\AppBundle\Helper;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Requirement;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;

final class SkippedOptionalRequirementsHelper
{
    /**
     * @param null|(\Closure(): list<Requirement>) $beforeFlush
     *
     * @return null|list<Requirement>
     */
    public static function flush(
        EntityManagerInterface $em,
        ContributorInterface $contributor,
        ?ContributorInterface $source = null,
        bool $removeSource = false,
        ?\Closure $beforeFlush = null
    ): ?array {
        $identities = [];
        foreach (null === $source ? [$contributor] : [$contributor, $source] as $identity) {
            if (!$em->contains($identity) || $em->getUnitOfWork()->isScheduledForInsert(entity: $identity)) {
                continue;
            }

            $metadata = $em->getClassMetadata(className: ClassUtils::getClass(object: $identity));
            $table = $metadata->getTableName();
            $id = $metadata->getIdentifierValues(entity: $identity)['id'];
            $identities[$table . ':' . $id] = [$table, $id, $identity];
        }

        $flush = static function () use ($em, $identities, $contributor, $source, $removeSource, $beforeFlush): ?array {
            // Lock both identities in a stable order and retain locks until the flush commits.
            ksort(array: $identities);
            foreach ($identities as [$table, $id, $identity]) {
                $history = $em->getConnection()->fetchOne(query: "SELECT skipped_optional_requirements FROM {$table} WHERE id = :id FOR UPDATE", params: ['id' => $id]);
                if (false === $history) {
                    throw new \RuntimeException(message: 'The contributor no longer exists.');
                }
                foreach (json_decode(json: $history ?? '[]', associative: true, depth: 512, flags: JSON_THROW_ON_ERROR) as $key) {
                    $identity->skipOptionalRequirement(key: $key);
                }
            }

            foreach ($source?->getSkippedOptionalRequirements() ?? [] as $key) {
                $contributor->skipOptionalRequirement(key: $key);
            }

            if ($removeSource && null !== $source) {
                $em->remove($source);
            }

            $result = $beforeFlush?->__invoke();
            $em->flush();

            return $result;
        };

        return [] === $identities ? $flush() : $em->getConnection()->transactional(func: $flush);
    }
}
