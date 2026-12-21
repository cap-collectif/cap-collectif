<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Traits\ReferenceTrait;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PreFlushEventArgs;

class ReferenceEventListener
{
    final public const REFERENCE_TRAIT = ReferenceTrait::class;

    private $lastProposalFormsReferences = [];

    public function preFlush(PreFlushEventArgs $args)
    {
        $om = $args->getEntityManager();
        $uow = $args->getEntityManager()->getUnitOfWork();

        foreach ($uow->getScheduledEntityInsertions() as $entityInsertion) {
            $classMetaData = $om->getClassMetadata(className: $entityInsertion::class);

            if (!$this->hasTrait(reflectionClass: $classMetaData->getReflectionClass())) {
                continue;
            }

            if ($entityInsertion instanceof Proposal && $entityInsertion->getReference()) {
                $this->synchronizeProposalFormReference(om: $om, proposal: $entityInsertion);

                continue;
            }

            // Explicit references are used by fixtures and must not be replaced.
            if (!$entityInsertion->getReference()) {
                $this->updateReferenceIsNecessary(om: $om, entity: $entityInsertion);
            }
        }
    }

    private function synchronizeProposalFormReference(EntityManagerInterface $om, Proposal $proposal): void
    {
        $proposalForm = $proposal->getProposalForm();
        $reference = $proposal->getReference();

        if ($om->getUnitOfWork()->isScheduledForInsert(entity: $proposalForm)) {
            $proposalForm->synchronizeLastProposalReference(reference: $reference);

            return;
        }

        $om
            ->getRepository('CapcoAppBundle:ProposalForm')
            ->synchronizeLastProposalReference($proposalForm->getId(), $reference)
        ;
    }

    private function updateReferenceIsNecessary(EntityManagerInterface $om, $entity): void
    {
        if ($entity instanceof Proposal) {
            $proposalForm = $entity->getProposalForm();

            $proposalFormRep = $om->getRepository('CapcoAppBundle:ProposalForm');

            $nextReference = $proposalFormRep->allocateNextProposalReference($proposalForm->getId());
            if (null === $nextReference) {
                if (!$om->getUnitOfWork()->isScheduledForInsert(entity: $proposalForm)) {
                    throw new \LogicException(message: 'Cannot allocate a proposal reference for an unknown proposal form.');
                }

                $nextReference = $proposalForm->allocateNextProposalReference();
            }

            $entity->setReference(reference: $nextReference);

            return;
        }

        $lastEntity = $om
            ->getRepository($entity::class)
            ->findOneBy(criteria: [], orderBy: ['reference' => 'DESC'])
        ;

        if ($entity instanceof ProposalForm) {
            if (!empty($this->lastProposalFormsReferences)) {
                $entity->setReference(reference: end(array: $this->lastProposalFormsReferences) + 1);
                $this->lastProposalFormsReferences[] = $entity->getReference();

                return;
            }
            if (null === $lastEntity) {
                $entity->setReference(reference: 1);
            } else {
                $entity->setReference(reference: $lastEntity->getReference() + 1);
            }

            $this->lastProposalFormsReferences[] = $entity->getReference();

            return;
        }

        if (null === $lastEntity) {
            $entity->setReference(1);
        } else {
            $entity->setReference($lastEntity->getReference() + 1);
        }
    }

    private function hasTrait(\ReflectionClass $reflectionClass): bool
    {
        if (\in_array(needle: self::REFERENCE_TRAIT, haystack: $reflectionClass->getTraitNames(), strict: true)) {
            return true;
        }

        return false;
    }
}
