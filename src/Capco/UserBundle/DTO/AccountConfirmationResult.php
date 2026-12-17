<?php

declare(strict_types=1);

namespace Capco\UserBundle\DTO;

use Capco\AppBundle\Message\PublishAccountContributions;

final class AccountConfirmationResult
{
    /** @param list<PublishAccountContributions> $publications */
    public function __construct(public readonly array $publications = []) {}
}
