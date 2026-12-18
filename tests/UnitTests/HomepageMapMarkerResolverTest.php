<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\GraphQL\Resolver\Project\HomepageMapMarkerResolver;
use Capco\AppBundle\GraphQL\Resolver\Project\ProjectAddressResolver;
use PHPUnit\Framework\TestCase;

/** @internal */
final class HomepageMapMarkerResolverTest extends TestCase
{
    /** @dataProvider projects */
    public function testOnlyVisibleProjectsWithCoordinatesHaveMarkers(bool $visible, ?string $address, bool $shown): void
    {
        $project = $this->createMock(Project::class);
        $project->expects(self::once())->method('canDisplay')->with(null)->willReturn($visible);
        $project->expects($visible ? self::once() : self::never())->method('getAddress')->willReturn($address);

        $resolver = new HomepageMapMarkerResolver(addressResolver: new ProjectAddressResolver());

        self::assertSame($shown ? $project : null, $resolver(project: $project, viewer: null));
    }

    /** @return iterable<string, array{bool, null|string, bool}> */
    public static function projects(): iterable
    {
        $address = '[{"geometry":{"location":{"lat":0,"lng":0},"location_type":"ROOFTOP"}}]';

        yield 'visible at zero coordinates' => [true, $address, true];

        yield 'inaccessible' => [false, $address, false];

        yield 'no address' => [true, null, false];

        yield 'no coordinates' => [true, '[{"formatted_address":"Paris"}]', false];
    }
}
