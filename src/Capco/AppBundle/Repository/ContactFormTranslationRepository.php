<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\ContactForm\ContactFormTranslation;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|ContactFormTranslation find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|ContactFormTranslation findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method ContactFormTranslation[] findAll()
 *
 * @phpstan-method ContactFormTranslation[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ContactFormTranslationRepository extends EntityRepository {}
