<?php

declare(strict_types=1);

namespace Capco\Tests\Controller\Site;

use Capco\AppBundle\Service\Encryptor;
use Capco\Tests\IdentityWebTestCase;
use Symfony\Component\BrowserKit\Cookie;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks the Symfony response before it is handed off to Next.js.
 */
final class HomepageReturnTest extends IdentityWebTestCase
{
    public function testAccountNoticeSurvivesRedirectAndIsReadOnce(): void
    {
        $this->browser->request('GET', '/?deleteType=SOFT');
        self::assertResponseRedirects('/');
        self::assertNotNull($this->browser->getCookieJar()->get('PHPSESSID'));

        $this->browser->request('GET', '/', server: ['HTTP_X_CAPCO_HOMEPAGE_CONTEXT' => 'locale']);
        $prefetch = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame([], $prefetch['notices']);

        $this->browser->request('GET', '/', server: ['HTTP_X_CAPCO_HOMEPAGE_CONTEXT' => 'notices']);
        $render = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, flags: \JSON_THROW_ON_ERROR);
        self::assertCount(1, $render['notices']['success']);

        $this->browser->request('GET', '/', server: ['HTTP_X_CAPCO_HOMEPAGE_CONTEXT' => 'notices']);
        $reload = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame([], $reload['notices']);
    }

    public function testParticipationReturnSetsItsCookieBeforeHandoff(): void
    {
        $encryptor = self::getContainer()->get(Encryptor::class);
        $payload = $encryptor->encryptData(json_encode([
            'participantCookie' => $encryptor->encryptData('test-participant-token'),
        ], \JSON_THROW_ON_ERROR));

        $this->browser->request('GET', '/?' . http_build_query([
            'participationCookies' => $payload,
            'workflow' => 'requirements',
        ]));

        self::assertResponseRedirects('/?workflow=requirements');
        self::assertSame('test-participant-token', $this->browser->getCookieJar()->get('CapcoParticipant')?->getValue());
        self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective('no-store'));
    }

    public function testInternalContextIsPrivate(): void
    {
        $this->browser->request('GET', '/', server: [
            'HTTP_X_CAPCO_HOMEPAGE_CONTEXT' => 'locale',
            'REMOTE_ADDR' => '127.0.0.1',
        ]);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective('no-store'));
    }

    public function testHomepageDiscardsStaleParticipationCookiesBeforeHandoff(): void
    {
        $this->setFeatureFlags(['multilangue' => false, 'homepage_nextjs' => true]);
        $cookies = $this->browser->getCookieJar();
        $cookies->set(new Cookie('CapcoParticipant', 'stale-participant-token', null, '/', 'capco.test', true));
        $cookies->set(new Cookie('CapcoAnonReply', 'stale-reply-token', null, '/', 'capco.test', true));

        $this->browser->request('GET', '/?utm_source=newsletter');

        self::assertResponseRedirects('/?utm_source=newsletter');
        $headers = $this->browser->getResponse()->headers;
        self::assertTrue($headers->hasCacheControlDirective('private'));
        self::assertTrue($headers->hasCacheControlDirective('no-store'));
        self::assertNull($cookies->get('CapcoParticipant'));
        self::assertNull($cookies->get('CapcoAnonReply'));

        $this->browser->followRedirect();
        self::assertResponseStatusCodeSame(418);
    }
}
