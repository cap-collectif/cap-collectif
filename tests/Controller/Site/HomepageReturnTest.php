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
        $this->browser->request(method: 'GET', uri: '/?deleteType=SOFT');
        self::assertResponseRedirects(expectedLocation: '/');
        self::assertNotNull($this->browser->getCookieJar()->get(name: 'PHPSESSID'));

        $this->browser->request(method: 'GET', uri: '/', server: ['HTTP_X_CAPCO_HOMEPAGE_CONTEXT' => 'locale']);
        $prefetch = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame([], $prefetch['notices']);

        $this->browser->request(method: 'GET', uri: '/', server: ['HTTP_X_CAPCO_HOMEPAGE_CONTEXT' => 'notices']);
        $render = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, flags: \JSON_THROW_ON_ERROR);
        self::assertCount(1, $render['notices']['success']);

        $this->browser->request(method: 'GET', uri: '/', server: ['HTTP_X_CAPCO_HOMEPAGE_CONTEXT' => 'notices']);
        $reload = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame([], $reload['notices']);
    }

    public function testParticipationReturnSetsItsCookieBeforeHandoff(): void
    {
        $encryptor = self::getContainer()->get(id: Encryptor::class);
        $payload = $encryptor->encryptData(json_encode(value: [
            'participantCookie' => $encryptor->encryptData('test-participant-token'),
        ], flags: \JSON_THROW_ON_ERROR));

        $this->browser->request(method: 'GET', uri: '/?' . http_build_query(data: [
            'participationCookies' => $payload,
            'workflow' => 'requirements',
        ]));

        self::assertResponseRedirects(expectedLocation: '/?workflow=requirements');
        self::assertSame('test-participant-token', $this->browser->getCookieJar()->get(name: 'CapcoParticipant')?->getValue());
        self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective(key: 'no-store'));
    }

    public function testInternalContextIsPrivate(): void
    {
        $this->browser->request(method: 'GET', uri: '/', server: [
            'HTTP_X_CAPCO_HOMEPAGE_CONTEXT' => 'locale',
            'REMOTE_ADDR' => '127.0.0.1',
        ]);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame(headerName: 'Content-Type', expectedValue: 'application/json');
        self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective(key: 'no-store'));
    }

    public function testHomepageDiscardsStaleParticipationCookiesBeforeHandoff(): void
    {
        $this->setFeatureFlags(overrides: ['multilangue' => false, 'homepage_nextjs' => true]);
        $cookies = $this->browser->getCookieJar();
        $cookies->set(cookie: new Cookie(name: 'CapcoParticipant', value: 'stale-participant-token', domain: 'capco.test', secure: true));
        $cookies->set(cookie: new Cookie(name: 'CapcoAnonReply', value: 'stale-reply-token', domain: 'capco.test', secure: true));

        $this->browser->request(method: 'GET', uri: '/?utm_source=newsletter');

        self::assertResponseRedirects(expectedLocation: '/?utm_source=newsletter');
        $headers = $this->browser->getResponse()->headers;
        self::assertTrue($headers->hasCacheControlDirective(key: 'private'));
        self::assertTrue($headers->hasCacheControlDirective(key: 'no-store'));
        self::assertNull($cookies->get(name: 'CapcoParticipant'));
        self::assertNull($cookies->get(name: 'CapcoAnonReply'));

        $this->browser->followRedirect();
        self::assertResponseStatusCodeSame(expectedCode: 418);
    }
}
