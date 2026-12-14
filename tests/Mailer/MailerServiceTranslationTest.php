<?php

namespace Capco\Tests\Mailer;

use Capco\AppBundle\Mailer\MailerFactory;
use Capco\AppBundle\Mailer\MailerService;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Guards the injected mailer translator used by asynchronous notifications.
 */
class MailerServiceTranslationTest extends KernelTestCase
{
    public function testMailerTranslatorLoadsFrenchPriorModerationCatalog(): void
    {
        self::bootKernel();

        $mailer = static::getContainer()->get(id: MailerService::class);
        $property = new \ReflectionProperty(class: MailerFactory::class, property: 'translator');
        $property->setAccessible(accessible: true);

        /** @var TranslatorInterface $translator */
        $translator = $property->getValue(object: $mailer);
        $translation = $translator->trans(
            id: 'admin.proposal.moderation.pending.subject.proposal',
            parameters: ['project' => 'QA20796'],
            domain: 'CapcoAppBundle',
            locale: 'fr-FR'
        );

        self::assertStringNotContainsString('admin.proposal.moderation.pending.subject.proposal', $translation);
        self::assertStringContainsString('QA20796', $translation);
    }

    public function testFrenchPriorModerationCatalogCanBeRenderedWithTwig(): void
    {
        self::bootKernel();

        $translator = static::getContainer()->get(id: 'translator.default');
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $twig = new Environment(loader: new ArrayLoader());
        $twig->addExtension(extension: new TranslationExtension(translator: $translator));

        $translation = $twig->createTemplate(
            template: '{{ "admin.proposal.moderation.pending.title-proposal"|trans({}, "CapcoAppBundle", "fr-FR") }}'
        )->render();

        self::assertSame('Une nouvelle proposition est à modérer', $translation);
    }
}
