<?php

namespace Capco\Tests\EventListener;

use Capco\AppBundle\Entity\UserConnection;
use Capco\Tests\IdentityWebTestCase;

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
final class AuthenticationHandlerTest extends IdentityWebTestCase
{
    public function testFailedLoginReportsOnlyRecentAttemptsForTheSameEmailAndIp(): void
    {
        $user = $this->account();
        foreach (['192.0.2.1', '192.0.2.1', '192.0.2.2'] as $ip) {
            $connection = (new UserConnection())->setEmail(email: $user->getEmail())->setUser(user: $user)->setIpAddress(ipAddress: $ip)->setDatetime(datetime: new \DateTime(datetime: '-10 minutes'))->setSuccess(success: false);
            $this->em->persist($connection);
        }
        foreach ([[$user->getEmail(), '-2 hours', false], [$this->uniqueEmail(), '-10 minutes', false], [$user->getEmail(), '-10 minutes', true]] as [$email, $date, $success]) {
            $connection = (new UserConnection())->setEmail(email: $email)->setUser(user: $user)->setIpAddress(ipAddress: '192.0.2.1')->setDatetime(datetime: new \DateTime(datetime: $date))->setSuccess(success: $success);
            $this->em->persist($connection);
        }
        $this->em->flush();

        $this->browser->request(method: 'POST', uri: '/login_check', parameters: [], files: [], server: ['CONTENT_TYPE' => 'application/json', 'REMOTE_ADDR' => '192.0.2.1'], content: json_encode(value: ['username' => $user->getEmail(), 'password' => 'incorrect'], flags: \JSON_THROW_ON_ERROR));

        self::assertSame(401, $this->browser->getResponse()->getStatusCode());
        $payload = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('Bad credentials.', $payload['reason']);
        self::assertSame(3, $payload['failedAttempts']);
        $this->assertViewer(authenticated: false);
    }
}
