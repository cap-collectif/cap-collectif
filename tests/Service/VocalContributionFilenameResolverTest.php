<?php

namespace Capco\Tests\Service;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\Service\VocalContributionFilenameResolver;
use Capco\UserBundle\Entity\User;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 */
class VocalContributionFilenameResolverTest extends TestCase
{
    public function testUsesContributionIdAndMimeExtension(): void
    {
        $user = (new User())->setEmail(email: 'author@example.com');
        $vocal = (new VocalContribution())
            ->setId(id: 'vocal-id')
            ->setUser(user: $user)
            ->setMedia(media: (new Media())->setContentType(contentType: 'audio/webm'))
        ;

        self::assertSame('vocal-id.webm', (new VocalContributionFilenameResolver())->resolve(vocalContribution: $vocal));
    }

    public function testUsesContributionIdWhenContributorIsUnknown(): void
    {
        $vocal = (new VocalContribution())
            ->setId(id: 'vocal-id')
            ->setMedia(media: (new Media())->setContentType(contentType: 'audio/ogg'))
        ;

        self::assertSame('vocal-id.ogg', (new VocalContributionFilenameResolver())->resolve(vocalContribution: $vocal));
    }
}
