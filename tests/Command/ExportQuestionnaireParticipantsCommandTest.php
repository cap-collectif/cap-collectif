<?php

namespace Capco\Tests\Command;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Uses shared export paths without failure-safe final cleanup; fixture changes, where used,
 * are restored only after successful assertions.
 */
class ExportQuestionnaireParticipantsCommandTest extends KernelTestCase
{
    use CommandTestTrait;

    public const EXPECTED_DIRECTORY = __DIR__ . '/../../__snapshots__/exports/questionnaire';
    public const OUTPUT_DIRECTORY = __DIR__ . '/../../public/export/questionnaire';
    public const EXPECTED_FILE_NAMES = [
        'participants_projet-avec-questionnaire_questionnaire-des-jo-2024',
        'participants_projet-avec-questionnaire_questionnaire',
        'participants_projet-avec-questionnaire_etape-de-questionnaire-fermee',
        'participants_qui-doit-conquerir-le-monde-visible-par-les-admins-seulement_questionnaire-step-pour-admins',
        'participants_projet-avec-questionnaire-anonyme_questionnaire-step-anonymous',
        'participants_projet-pour-consolider-les-exports_questionnaire-export',
        'participants_projet-pour-le-group2_questionnaire-step-pour-group2',
        'participants_projet-avec-administrateur-de-projet_questionnaire-step-anonymous-project-owner',
    ];
    public const FULL_SUFFIX = '.csv';
    public const SIMPLIFIED_SUFFIX = '_simplified.csv';
    public const COMMAND = 'capco:export:questionnaire:participants';

    protected function setUp(): void
    {
        self::bootKernel();
    }

    public function testCommand(): void
    {
        $this->emptyOutputDirectory();

        $actualOutputs = $this->executeCommand(name: self::COMMAND);

        $completedFileNames = $this->getCompletedFileNames(suffix: self::FULL_SUFFIX);
        $simplifiedFileNames = $this->getCompletedFileNames(suffix: self::SIMPLIFIED_SUFFIX);

        $this->assertOutputs(actualOutputs: $actualOutputs, expectedFiles: array_merge($simplifiedFileNames, $completedFileNames));
    }

    public function testIfFileIsGeneratedIfUserWasUpdated(): void
    {
        [$commandTester, $options] = $this->executeFirstCommand(name: self::COMMAND);

        $this->updateUser(id: 'user6');

        $code = $commandTester->execute(input: $options);

        $this->assertStringContainsString('participants_projet-avec-questionnaire_questionnaire-des-jo-2024_simplified.csv', $commandTester->getDisplay());
        $this->assertStringContainsString('participants_projet-avec-questionnaire_questionnaire-des-jo-2024.csv', $commandTester->getDisplay());
        $this->assertSame(0, $code);

        $this->resetUserUpdatedAt(id: 'user6');
    }

    public function testIfFileIsGeneratedIfReplyWasUpdated(): void
    {
        [$commandTester, $options] = $this->executeFirstCommand(name: self::COMMAND);

        $this->updateReply();

        $code = $commandTester->execute(input: $options);

        $this->assertStringContainsString('participants_projet-avec-questionnaire_questionnaire-des-jo-2024_simplified.csv', $commandTester->getDisplay());
        $this->assertStringContainsString('participants_projet-avec-questionnaire_questionnaire-des-jo-2024.csv', $commandTester->getDisplay());
        $this->assertSame(0, $code);

        $this->resetReply();
    }

    public function testIfFileIsGeneratedIfAnonymousReplyWasUpdated(): void
    {
        [$commandTester, $options] = $this->executeFirstCommand(name: self::COMMAND);

        $this->updateAnonymousReply();

        $code = $commandTester->execute(input: $options);

        $this->assertStringContainsString('participants_projet-avec-questionnaire-anonyme_questionnaire-step-anonymous_simplified.csv', $commandTester->getDisplay());
        $this->assertStringContainsString('participants_projet-avec-questionnaire-anonyme_questionnaire-step-anonymous.csv', $commandTester->getDisplay());
        $this->assertSame(0, $code);

        $this->resetAnonymousReply();
    }

    private function updateReply(): void
    {
        $em = self::$kernel->getContainer()->get(id: 'doctrine')->getManager();
        $reply = $em->getRepository('CapcoAppBundle:Reply')->findOneBy(['id' => 'reply1']);
        $reply->setUpdatedAt(new \DateTime(datetime: '+ 1 day'));
        $em->persist($reply);
        $em->flush();
    }

    private function resetReply(): void
    {
        $em = self::$kernel->getContainer()->get(id: 'doctrine')->getManager();
        $reply = $em->getRepository('CapcoAppBundle:Reply')->findOneBy(['id' => 'reply1']);
        $reply->setUpdatedAt(new \DateTime(datetime: '2016-03-01 00:00:00'));
        $em->persist($reply);
        $em->flush();
    }

    private function updateAnonymousReply(): void
    {
        $em = self::$kernel->getContainer()->get(id: 'doctrine')->getManager();
        $reply = $em->getRepository('CapcoAppBundle:Reply')->findOneBy(['id' => 'replyAnonymous1']);
        $reply->setUpdatedAt(new \DateTime(datetime: '+ 1 day'));
        $em->persist($reply);
        $em->flush();
    }

    private function resetAnonymousReply(): void
    {
        $em = self::$kernel->getContainer()->get(id: 'doctrine')->getManager();
        $reply = $em->getRepository('CapcoAppBundle:Reply')->findOneBy(['id' => 'replyAnonymous1']);
        $reply->setUpdatedAt(new \DateTime(datetime: '2016-03-01 00:00:00'));
        $em->persist($reply);
        $em->flush();
    }
}
