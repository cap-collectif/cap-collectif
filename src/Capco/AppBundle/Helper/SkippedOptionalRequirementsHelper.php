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
            if (!$em->contains($identity) || $em->getUnitOfWork()->isScheduledForInsert($identity)) {
                continue;
            }

            $metadata = $em->getClassMetadata(ClassUtils::getClass($identity));
            $table = $metadata->getTableName();
            $id = $metadata->getIdentifierValues($identity)['id'];
            $identities[$table . ':' . $id] = [$table, $id, $identity];
        }

        $flush = static function () use ($em, $identities, $contributor, $source, $removeSource, $beforeFlush): ?array {
            // Lock both identities in a stable order and retain locks until the flush commits.
            ksort($identities);
            foreach ($identities as [$table, $id, $identity]) {
                $history = $em->getConnection()->fetchOne("SELECT skipped_optional_requirements FROM {$table} WHERE id = :id FOR UPDATE", ['id' => $id]);
                if (false === $history) {
                    throw new \RuntimeException('The contributor no longer exists.');
                }
                foreach (json_decode($history ?? '[]', true, 512, JSON_THROW_ON_ERROR) as $key) {
                    $identity->skipOptionalRequirement($key);
                }
            }

            foreach ($source?->getSkippedOptionalRequirements() ?? [] as $key) {
                $contributor->skipOptionalRequirement($key);
            }

            if ($removeSource && null !== $source) {
                $em->remove($source);
            }

            $result = $beforeFlush?->__invoke();
            $em->flush();

            return $result;
        };

        return [] === $identities ? $flush() : $em->getConnection()->transactional($flush);
    }
}
