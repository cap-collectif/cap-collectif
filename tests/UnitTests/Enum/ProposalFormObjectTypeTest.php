<?php

namespace Capco\Tests\UnitTests\Enum;

use Capco\AppBundle\Enum\ProposalFormObjectType;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Ensures petition remains a first-class proposal-form object type.
 */
class ProposalFormObjectTypeTest extends TestCase
{
    public function testPetitionIsAProposalFormObjectType(): void
    {
        self::assertSame('petition', ProposalFormObjectType::PETITION);
    }
}
