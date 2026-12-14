<?php

namespace Capco\Tests\UserBundle\Security;

use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Handler\CasHandler;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class CASLogoutHandlerTest extends IdentityWebTestCase
{
    /** @dataProvider featureStates */
    public function testLogoutRemovesLocalAuthenticationAndCallsCasOnlyWhenEnabled(bool $enabled): void
    {
        $configuration = $this->em->getRepository(CASSSOConfiguration::class)->findOneBy(criteria: []) ?? new CASSSOConfiguration();
        $configuration->setEnabled(enabled: true);
        $this->em->persist($configuration);
        $this->em->flush();
        $this->setFeature(feature: 'login_cas', enabled: $enabled);
        $cas = $this->createMock(CasHandler::class);
        $cas->expects($enabled ? self::once() : self::never())->method('logout')->with('/');
        self::getContainer()->set(id: CasHandler::class, service: $cas);
        $this->login(email: $this->account()->getEmail());
        $this->browser->request(method: 'GET', uri: '/logout', parameters: [], files: [], server: ['HTTP_REFERER' => '/']);
        self::assertSame('/', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->assertViewer(authenticated: false);
    }

    /** @return iterable<string, array{bool}> */
    public static function featureStates(): iterable
    {
        yield 'CAS enabled' => [true];

        yield 'CAS disabled' => [false];
    }
}
