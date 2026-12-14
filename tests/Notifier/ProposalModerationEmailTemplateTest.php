<?php

namespace Capco\Tests\Notifier;

use Capco\AppBundle\Entity\CategoryImage;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Mailer\Message\Contribution\ContributionModerationMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalModerationPendingAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalModerationPublicationMessage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\XliffFileLoader;
use Symfony\Component\Translation\Translator;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Locks the shared visual and privacy contract of prior-moderation emails without adding local translations.
 */
class ProposalModerationEmailTemplateTest extends TestCase
{
    public function testModerationPreheaderUsesTranslationsAndHandlesMissingStep(): void
    {
        $translator = new Translator(locale: 'fr-FR');
        $translator->addLoader(format: 'xlf', loader: new XliffFileLoader());
        foreach (['fr-FR', 'en-GB'] as $locale) {
            $translator->addResource(format: 'xlf', resource: __DIR__ . '/../../translations/CapcoAppBundle+intl-icu.' . $locale . '.xlf', locale: $locale, domain: 'CapcoAppBundle+intl-icu');
        }
        $twig = new Environment(loader: new ArrayLoader(templates: ['preheader' => $this->getTemplate(name: 'Proposal/moderationPreheader.html.twig')]), options: ['autoescape' => 'html', 'strict_variables' => true]);
        $twig->addFilter(filter: new TwigFilter(name: 'trans', callable: static fn (string $key, array $parameters, string $domain, string $locale): string => $translator->trans(id: $key, parameters: $parameters, domain: $domain, locale: $locale)));
        $proposal = ['step' => ['title' => 'Dépôt', 'project' => ['title' => 'Projet']]];

        self::assertStringContainsString('Projet « Projet », étape « Dépôt ».', $twig->render(name: 'preheader', context: ['proposal' => $proposal, 'user_locale' => 'fr-FR']));
        self::assertStringContainsString('Project “Projet”, step “Dépôt”.', $twig->render(name: 'preheader', context: ['proposal' => $proposal, 'user_locale' => 'en-GB']));
        self::assertSame('', trim(string: $twig->render(name: 'preheader', context: ['proposal' => ['step' => null], 'user_locale' => 'fr-FR'])));
        self::assertSame('', trim(string: $twig->render(name: 'preheader', context: ['proposal' => ['step' => ['title' => 'Dépôt', 'project' => null]], 'user_locale' => 'fr-FR'])));
    }

    public function testPendingAdministrationEmailUsesTheStandardModerationLayout(): void
    {
        $template = $this->getTemplate(name: 'Proposal/notifyModerationPendingAdmin.html.twig');

        self::assertStringContainsString('@CapcoMail/standardLayoutNew.html.twig', $template);
        self::assertStringContainsString('app_logo_url()', $template);
        self::assertStringContainsString('global-hello', $template);
        self::assertStringContainsString('footer_mail', $template);
        self::assertStringContainsString('href="{{ adminUrl }}"', $template);
        self::assertStringContainsString("'admin.proposal.moderation.pending.review-' ~ objectType|lower", $template);
        self::assertStringContainsString('proposal.title', $template);
        self::assertStringContainsString('proposal.createdAt', $template);
        self::assertStringContainsString('contributionCard.html.twig', $template);
    }

    public function testModerationRefusalEmailUsesTheStandardLayout(): void
    {
        $template = $this->getTemplate(name: 'notifyModeration.html.twig');

        self::assertStringContainsString('@CapcoMail/standardLayoutNew.html.twig', $template);
        self::assertStringContainsString('app_logo_url()', $template);
        self::assertStringContainsString('hello-username', $template);
        self::assertStringContainsString('footer_mail', $template);
        self::assertStringContainsString('contribution.trashedReason', $template);
        self::assertStringContainsString('contributionCard.html.twig', $template);
        self::assertStringContainsString("'{projectTitle}': contribution.step.project.title", $template);
        self::assertStringContainsString('admin.proposal.moderation.reason-label', $template);
        self::assertStringContainsString('this-message-was-sent-because-you-participated-in-the-platform', $template);
    }

    public function testModerationEmailsContainTheTrashLinkWhenAvailable(): void
    {
        $twig = new Environment(loader: new ArrayLoader(templates: [
            'refusal' => $this->getTemplate(name: 'notifyModeration.html.twig'),
            '@CapcoMail/Proposal/contributionCard.html.twig' => $this->getTemplate(name: 'Proposal/contributionCard.html.twig'),
            '@CapcoMail/standardLayoutNew.html.twig' => '{% block core_mail %}{% endblock %}{% block footer_mail %}{% endblock %}',
        ]));
        $twig->addFilter(filter: new TwigFilter(name: 'trans', callable: static fn (string $key): string => $key));
        $twig->addFunction(function: new TwigFunction(name: 'app_logo_url', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'capco_site_color_value', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'media_public_url', callable: static fn () => ''));
        $twig->addFunction(function: new TwigFunction(name: 'asset', callable: static fn (string $path): string => $path));

        $vars = [
            'contribution' => ['trashedReason' => 'Reason', 'title' => 'Title', 'media' => null, 'step' => ['project' => ['title' => 'Project']]],
            'username' => 'Author', 'siteName' => 'Site', 'platformName' => 'Platform',
            'user_locale' => 'fr-FR', 'baseUrl' => 'https://example.test/',
            'trashUrl' => 'https://example.test/trash',
        ];
        $comment = $twig->render(name: 'refusal', context: [...$vars, 'objectType' => null]);
        $proposal = $twig->render(name: 'refusal', context: [...$vars, 'objectType' => 'PETITION']);
        self::assertStringContainsString('href="https://example.test/trash"', $comment);
        self::assertStringNotContainsString('hello-username', $comment);
        self::assertStringContainsString('hello-username', $proposal);
        self::assertStringContainsString('href="https://example.test/trash"', $proposal);
        self::assertStringNotContainsString('href=', $twig->render(name: 'refusal', context: [...$vars, 'objectType' => null, 'trashUrl' => null]));
        self::assertStringNotContainsString('href=', $twig->render(name: 'refusal', context: [...$vars, 'objectType' => 'PETITION', 'trashUrl' => null]));
    }

    public function testPendingAdministrationMessageKeepsTheStandardLayoutVariables(): void
    {
        $author = $this->createMock(Participant::class);
        $author->method('getDisplayName')->willReturn('Ada');
        $proposal = $this->createMock(Proposal::class);
        $proposal->method('getAuthor')->willReturn($author);

        $vars = ProposalModerationPendingAdminMessage::getMyTemplateVars(proposal: $proposal, params: [
            'proposalURL' => 'https://example.test/proposal',
            'adminURL' => 'https://example.test/admin/proposal',
            'baseURL' => 'https://example.test',
            'siteName' => 'Platform',
            'siteURL' => 'https://example.test',
            'platformName' => 'Platform',
            'timezone' => 'Europe/Paris',
        ]);

        self::assertSame('https://example.test', $vars['baseUrl']);
        self::assertSame('Platform', $vars['siteName']);
        self::assertSame('https://example.test', $vars['siteUrl']);
        self::assertSame('Platform', $vars['platformName']);
        self::assertSame('Europe/Paris', $vars['timezone']);
    }

    public function testModerationPublicationEmailUsesTheReceiptCardAndChangedMindBlock(): void
    {
        $template = $this->getTemplate(name: 'Proposal/notifyModerationPublication.html.twig');

        self::assertStringContainsString("'front.proposal-vote.confirmation-title'", $template);
        self::assertStringContainsString('contributionCard.html.twig', $template);
        self::assertStringContainsString("'front.proposal-vote.confirmation-changed-mind'", $template);
        self::assertStringContainsString("'admin.proposal.moderation.publication.delete-help'", $template);
        self::assertStringContainsString("{'objectType': objectType|lower}", $template);
        self::assertStringContainsString("'admin.proposal.moderation.publication.delete-'", $template);
        self::assertStringNotContainsString('.create.redirecting', $template);
    }

    /**
     * @dataProvider publicationIntroductions
     *
     * @param null|array{preventProposalDelete: bool, project: null|array{title: string}} $step
     */
    public function testPublicationIntroductionUsesTheLocalizedContributionType(string $locale, string $objectType, ?array $step, string $expected): void
    {
        $translator = new Translator(locale: $locale);
        $translator->addLoader(format: 'xlf', loader: new XliffFileLoader());
        $translator->addResource(format: 'xlf', resource: __DIR__ . '/../../translations/CapcoAppBundle+intl-icu.' . $locale . '.xlf', locale: $locale, domain: 'CapcoAppBundle+intl-icu');
        $twig = new Environment(loader: new ArrayLoader(templates: [
            'publication' => $this->getTemplate(name: 'Proposal/notifyModerationPublication.html.twig'),
            '@CapcoMail/Proposal/contributionCard.html.twig' => '',
            '@CapcoMail/standardLayoutNew.html.twig' => '{% block core_mail %}{% endblock %}',
        ]), options: ['autoescape' => 'html', 'strict_variables' => true]);
        $twig->addFilter(filter: new TwigFilter(name: 'trans', callable: static fn (string $key, array $parameters, string $domain, string $language): string => $translator->trans(id: $key, parameters: $parameters, domain: $domain, locale: $language)));
        $twig->addFunction(function: new TwigFunction(name: 'app_logo_url', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'capco_site_color_value', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'asset', callable: static fn (string $path): string => $path));

        $html = $twig->render(name: 'publication', context: [
            'proposal' => ['title' => 'Test', 'step' => $step], 'objectType' => $objectType,
            'username' => 'Auteur', 'siteName' => 'Site', 'platformName' => 'Platform',
            'user_locale' => $locale, 'baseUrl' => 'https://example.test/', 'proposalUrl' => 'https://example.test/proposal',
        ]);

        self::assertStringContainsString($expected, $html);
        self::assertStringNotContainsString('admin.proposal.moderation.publication.confirmation-intro', $html);
    }

    /** @return iterable<string, array{string, string, null|array{preventProposalDelete: bool, project: null|array{title: string}}, string}> */
    public static function publicationIntroductions(): iterable
    {
        $step = ['preventProposalDelete' => true, 'project' => ['title' => 'Projet & <test>']];

        yield 'pétition' => ['fr-FR', 'PETITION', $step, 'Merci d’avoir participé au projet « Projet &amp; &lt;test&gt; » en déposant une pétition :'];

        yield 'projet' => ['fr-FR', 'PROJECT', $step, 'Merci d’avoir participé au projet « Projet &amp; &lt;test&gt; » en déposant un projet :'];

        yield 'proposition' => ['fr-FR', 'PROPOSAL', $step, 'Merci d’avoir participé au projet « Projet &amp; &lt;test&gt; » en déposant une proposition :'];

        yield 'traduction absente' => ['en-GB', 'PETITION', $step, 'The petition &quot;Test&quot; has been successfully published.'];

        yield 'étape absente' => ['fr-FR', 'PETITION', null, 'La pétition « Test » a été publiée avec succès.'];

        yield 'projet absent' => ['fr-FR', 'PETITION', ['preventProposalDelete' => true, 'project' => null], 'La pétition « Test » a été publiée avec succès.'];
    }

    /** @dataProvider greetingLocales */
    public function testModerationEmailGreetingsAndHeadingOrder(string $locale, string $authorGreeting, string $adminGreeting): void
    {
        $translator = new Translator(locale: $locale);
        $translator->addLoader(format: 'xlf', loader: new XliffFileLoader());
        $translator->addResource(format: 'xlf', resource: __DIR__ . '/../../translations/CapcoAppBundle+intl-icu.' . $locale . '.xlf', locale: $locale, domain: 'CapcoAppBundle+intl-icu');
        $twig = new Environment(loader: new ArrayLoader(templates: [
            'pending' => $this->getTemplate(name: 'Proposal/notifyModerationPendingAdmin.html.twig'),
            'publication' => $this->getTemplate(name: 'Proposal/notifyModerationPublication.html.twig'),
            'refusal' => $this->getTemplate(name: 'notifyModeration.html.twig'),
            '@CapcoMail/Proposal/contributionCard.html.twig' => $this->getTemplate(name: 'Proposal/contributionCard.html.twig'),
            '@CapcoMail/standardLayoutNew.html.twig' => '{% block core_mail %}{% endblock %}{% block footer_mail %}{% endblock %}',
        ]), options: ['autoescape' => 'html', 'strict_variables' => true]);
        $twig->addFilter(filter: new TwigFilter(name: 'trans', callable: static fn (string $key, array $parameters, string $domain, string $language): string => $translator->trans(id: $key, parameters: $parameters, domain: $domain, locale: $language)));
        $twig->addFilter(filter: new TwigFilter(name: 'localizeddate', callable: static fn () => 'date'));
        $twig->addFunction(function: new TwigFunction(name: 'app_logo_url', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'capco_site_color_value', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'media_public_url', callable: static fn () => ''));
        $twig->addFunction(function: new TwigFunction(name: 'asset', callable: static fn (string $path): string => $path));
        $proposal = [
            'title' => 'Petition title', 'summary' => 'Summary', 'body' => 'Body', 'createdAt' => new \DateTimeImmutable(),
            'step' => ['preventProposalDelete' => true, 'project' => ['title' => 'Project']],
            'media' => null, 'trashedReason' => 'Reason',
        ];
        $vars = [
            'proposal' => $proposal, 'contribution' => $proposal, 'objectType' => 'PETITION',
            'username' => 'Ada & <Bob>', 'siteName' => 'Site', 'platformName' => 'Platform',
            'user_locale' => $locale, 'baseUrl' => 'https://example.test/', 'timezone' => 'Europe/Paris',
            'proposalUrl' => 'https://example.test/proposal', 'adminUrl' => 'https://example.test/admin', 'trashUrl' => null,
        ];

        $author = $this->createMock(Participant::class);
        $author->method('getDisplayName')->willReturn('Ada & <Bob>');
        $form = $this->createMock(ProposalForm::class);
        $form->method('getObjectType')->willReturn('PETITION');
        $messageProposal = $this->createMock(Proposal::class);
        $messageProposal->method('getAuthor')->willReturn($author);
        $messageProposal->method('getProposalForm')->willReturn($form);
        $pendingVars = ProposalModerationPendingAdminMessage::getMyTemplateVars(proposal: $messageProposal, params: [
            'proposalURL' => $vars['proposalUrl'], 'adminURL' => $vars['adminUrl'], 'baseURL' => $vars['baseUrl'],
            'siteName' => $vars['siteName'], 'siteURL' => $vars['baseUrl'], 'platformName' => $vars['platformName'],
            'timezone' => $vars['timezone'],
        ]);

        foreach (['pending', 'publication', 'refusal'] as $template) {
            $html = $twig->render(name: $template, context: 'pending' === $template ? [...$vars, ...$pendingVars, 'proposal' => $proposal] : $vars);
            if ('fr-FR' === $locale) {
                $titles = [
                    'pending' => 'Une nouvelle pétition est à modérer',
                    'publication' => 'Votre participation est confirmée',
                    'refusal' => 'Votre pétition a été modérée.',
                ];
                self::assertStringContainsString($titles[$template], $html);
            }
            $heading = strpos(haystack: $html, needle: '<h1');
            $greeting = strpos(haystack: $html, needle: 'pending' === $template ? $adminGreeting : $authorGreeting);
            self::assertIsInt($heading);
            self::assertIsInt($greeting);
            self::assertLessThan($greeting, $heading, $template . ': title must precede the greeting');
            self::assertStringNotContainsString('👋', $html);
            self::assertStringNotContainsString('Ada &amp;amp;', $html);
            self::assertStringNotContainsString('<Bob>', $html);
            if ('pending' === $template) {
                self::assertStringNotContainsString($authorGreeting, $html);
                if ('fr-FR' === $locale) {
                    self::assertStringContainsString('Ada &amp; &lt;Bob&gt;', $html);
                }
            }
        }
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function greetingLocales(): iterable
    {
        yield 'French' => ['fr-FR', 'Bonjour Ada &amp; &lt;Bob&gt;,', 'Bonjour,'];

        yield 'English' => ['en-GB', 'Hello Ada &amp; &lt;Bob&gt;,', 'Hello,'];
    }

    /** @dataProvider contributionCardVariants */
    public function testContributionCardInAllModerationEmails(bool $withMedia, bool $withCategory, bool $withCategoryImage, string $expectedCover, bool $showIcon): void
    {
        $media = new Media();
        $categoryMedia = new Media();
        $proposal = (new Proposal())->setTitle(title: 'Petition title')->setSummary(summary: '<p>Résumé de la pétition</p>');
        $form = new ProposalForm();
        $step = $this->createMock(CollectStep::class);
        $step->method('getProject')->willReturn((new Project())->setTitle(title: 'Project'));
        $form->setStep(step: $step);
        $proposal->setProposalForm(proposalForm: $form);
        if ($withMedia) {
            $proposal->setMedia(media: $media);
        }
        if ($withCategory) {
            $category = (new ProposalCategory())->setColor(color: '#123456')->setIcon(icon: 'tree');
            if ($withCategoryImage) {
                $category->setCategoryImage(categoryImage: (new CategoryImage())->setImage(image: $categoryMedia));
            }
            $proposal->setCategory(category: $category);
        }

        $twig = new Environment(loader: new ArrayLoader(templates: [
            'pending' => $this->getTemplate(name: 'Proposal/notifyModerationPendingAdmin.html.twig'),
            'publication' => $this->getTemplate(name: 'Proposal/notifyModerationPublication.html.twig'),
            'refusal' => $this->getTemplate(name: 'notifyModeration.html.twig'),
            '@CapcoMail/Proposal/contributionCard.html.twig' => $this->getTemplate(name: 'Proposal/contributionCard.html.twig'),
            '@CapcoMail/standardLayoutNew.html.twig' => '{% block core_mail %}{% endblock %}{% block footer_mail %}{% endblock %}',
        ]), options: ['autoescape' => 'html', 'strict_variables' => true]);
        $twig->addFilter(filter: new TwigFilter(name: 'trans', callable: static fn (string $key): string => $key));
        $twig->addFilter(filter: new TwigFilter(name: 'localizeddate', callable: static fn () => 'date'));
        $twig->addFunction(function: new TwigFunction(name: 'app_logo_url', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'capco_site_color_value', callable: static fn () => '#ABCDEF'));
        $twig->addFunction(function: new TwigFunction(name: 'asset', callable: static fn (string $path): string => '/' . $path));
        $twig->addFunction(function: new TwigFunction(name: 'media_public_url', callable: static function (Media $image, string $format) use ($media): string {
            self::assertSame('email_proposal_card', $format);

            return $image === $media ? 'https://example.test/proposal.png' : 'https://example.test/category.png';
        }));
        $vars = [
            'proposal' => $proposal, 'contribution' => $proposal, 'objectType' => 'PETITION', 'username' => 'Author',
            'baseUrl' => 'https://example.test/', 'siteName' => 'Site', 'platformName' => 'Platform', 'user_locale' => 'fr-FR',
            'timezone' => 'Europe/Paris', 'proposalUrl' => 'https://example.test/proposal', 'adminUrl' => 'https://example.test/admin', 'trashUrl' => null,
        ];

        foreach (['pending', 'publication', 'refusal'] as $template) {
            $html = $twig->render(name: $template, context: $vars);
            self::assertStringContainsString('Petition title', $html);
            self::assertStringContainsString($expectedCover, $html);
            self::assertSame($showIcon, str_contains(haystack: $html, needle: '/image/email/category/tree.png'));
            if ($withMedia) {
                self::assertStringNotContainsString('https://example.test/category.png', $html);
            }
            if ('publication' === $template) {
                self::assertStringContainsString('href="https://example.test/proposal" style="color:#272B30;text-decoration:none;">Petition title</a>', $html);
            }
            if (!$withMedia) {
                self::assertStringContainsString($withCategory ? '#123456' : '#ABCDEF', $html);
            }
            if ('pending' === $template) {
                self::assertStringContainsString('Résumé de la pétition', $html);
                self::assertStringNotContainsString('<p>Résumé de la pétition</p>', $html);
            }
        }
        self::assertFileExists(__DIR__ . '/../../public/image/email/proposal-waves.png');
    }

    /** @return iterable<string, array{bool, bool, bool, string, bool}> */
    public static function contributionCardVariants(): iterable
    {
        yield 'default waves' => [false, false, false, '/image/email/proposal-waves.png', false];

        yield 'category color and icon' => [false, true, false, '/image/email/proposal-waves.png', true];

        yield 'category image and icon' => [false, true, true, 'https://example.test/category.png', true];

        yield 'proposal image takes priority' => [true, true, true, 'https://example.test/proposal.png', false];

        yield 'proposal image without category' => [true, false, false, 'https://example.test/proposal.png', false];
    }

    /** @dataProvider deletionSettings */
    public function testPublicationEmailOnlyOffersDeletionWhenAllowed(?bool $preventDeletion, bool $showDeletion): void
    {
        $form = new ProposalForm();
        if (null !== $preventDeletion) {
            $form->setStep(step: (new CollectStep())->setPreventProposalDelete(preventProposalDelete: $preventDeletion));
        }
        $proposal = (new Proposal())->setProposalForm(proposalForm: $form)->setTitle(title: 'Petition title');
        $twig = new Environment(loader: new ArrayLoader(templates: [
            'publication' => $this->getTemplate(name: 'Proposal/notifyModerationPublication.html.twig'),
            '@CapcoMail/Proposal/contributionCard.html.twig' => $this->getTemplate(name: 'Proposal/contributionCard.html.twig'),
            '@CapcoMail/standardLayoutNew.html.twig' => '{% block core_mail %}{% endblock %}{% block footer_mail %}{% endblock %}',
        ]));
        $twig->addFilter(filter: new TwigFilter(name: 'trans', callable: static fn (string $key): string => $key));
        $twig->addFunction(function: new TwigFunction(name: 'app_logo_url', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'capco_site_color_value', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'asset', callable: static fn (string $path): string => '/' . $path));
        $twig->addFunction(function: new TwigFunction(name: 'media_public_url', callable: static fn () => ''));

        $html = $twig->render(name: 'publication', context: [
            'proposal' => $proposal,
            'proposalUrl' => 'https://example.test/proposal',
            'objectType' => 'PETITION',
            'username' => 'Author',
            'siteName' => 'Site',
            'platformName' => 'Platform',
            'baseUrl' => 'https://example.test',
            'user_locale' => 'fr-FR',
        ]);

        self::assertStringContainsString('admin.proposal.moderation.publication.view-petition', $html);
        $document = new \DOMDocument();
        @$document->loadHTML(source: '<?xml encoding="utf-8" ?>' . $html);
        $xpath = new \DOMXPath(document: $document);
        self::assertSame((int) $showDeletion, $xpath->query(expression: '//table[@bgcolor="#F7F7F8" and contains(@style, "background-color:#F7F7F8")]//h2[contains(., "front.proposal-vote.confirmation-changed-mind")]')->length);
        foreach (['front.proposal-vote.confirmation-changed-mind', 'admin.proposal.moderation.publication.delete-help', 'admin.proposal.moderation.publication.delete-petition'] as $label) {
            if ($showDeletion) {
                self::assertStringContainsString($label, $html);
            } else {
                self::assertStringNotContainsString($label, $html);
            }
        }
    }

    /** @return iterable<string, array{?bool, bool}> */
    public static function deletionSettings(): iterable
    {
        yield 'allowed' => [false, true];

        yield 'prevented' => [true, false];

        yield 'missing step' => [null, false];
    }

    public function testAllProposalModerationSubjectsExposeThePetitionObjectType(): void
    {
        $form = $this->createMock(ProposalForm::class);
        $form->method('getObjectType')->willReturn('PETITION');
        $project = $this->createMock(Project::class);
        $project->method('getTitle')->willReturn('Project');
        $step = $this->createMock(CollectStep::class);
        $step->method('getProject')->willReturn($project);
        $proposal = $this->createMock(Proposal::class);
        $proposal->method('getProposalForm')->willReturn($form);
        $proposal->method('getStep')->willReturn($step);
        $proposal->method('getTitle')->willReturn('Petition title');

        self::assertSame('PETITION', ProposalModerationPendingAdminMessage::getMySubjectVars(proposal: $proposal, params: [])['objectType']);
        self::assertSame('PETITION', ProposalModerationPublicationMessage::getMySubjectVars(proposal: $proposal, params: [])['objectType']);
        self::assertSame('PETITION', ContributionModerationMessage::getMySubjectVars(contribution: $proposal, params: [])['objectType']);
    }

    public function testModerationEmailsUseObjectTypeSpecificLocoKeys(): void
    {
        $templates = [
            'pending' => $this->getTemplate(name: 'Proposal/notifyModerationPendingAdmin.html.twig'),
            'publication' => $this->getTemplate(name: 'Proposal/notifyModerationPublication.html.twig'),
            'refusal' => $this->getTemplate(name: 'notifyModeration.html.twig'),
        ];

        foreach ($templates as $template) {
            self::assertStringContainsString('objectType|lower', $template);
        }

        foreach ([
            'pending' => ['admin.proposal.moderation.pending.title-', 'admin.proposal.moderation.pending.body-', 'admin.proposal.moderation.pending.review-'],
            'publication' => ['front.contribution.', '.published-successfully', 'admin.proposal.moderation.publication.view-', 'admin.proposal.moderation.publication.delete-help', 'admin.proposal.moderation.publication.delete-', 'front.proposal-vote.confirmation-title', 'front.proposal-vote.confirmation-changed-mind'],
            'refusal' => ['admin.proposal.moderation.refusal.title-', 'admin.proposal.moderation.refusal.body-'],
        ] as $name => $keys) {
            foreach ($keys as $key) {
                self::assertStringContainsString("'{$key}'", $templates[$name]);
            }
        }
    }

    private function getTemplate(string $name): string
    {
        $template = file_get_contents(filename: __DIR__ . '/../../src/Capco/AppBundle/Mailer/templates/' . $name);

        self::assertIsString($template);

        return $template;
    }
}
