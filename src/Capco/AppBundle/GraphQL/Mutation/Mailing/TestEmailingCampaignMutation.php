<?php

namespace Capco\AppBundle\GraphQL\Mutation\Mailing;

use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\EmailingCampaign\AbstractEmailingCampaignMessage;
use Capco\AppBundle\Mailer\Message\EmailingCampaign\TestEmailingCampaignMessage;
use Capco\AppBundle\Security\EmailingCampaignVoter;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Twig\Environment;

class TestEmailingCampaignMutation extends AbstractEmailingCampaignMutation
{
    use MutationTrait;

    public function __construct(
        GlobalIdResolver $resolver,
        EntityManagerInterface $entityManager,
        AuthorizationCheckerInterface $authorizationChecker,
        private readonly MailerService $mailerService,
        private readonly SiteParameterResolver $siteParams,
        private readonly RouterInterface $router,
        private readonly Environment $twig
    ) {
        parent::__construct(resolver: $resolver, entityManager: $entityManager, authorizationChecker: $authorizationChecker);
    }

    /**
     * @return array<string, null|string>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $error = null;

        try {
            $emailingCampaign = $this->getSendableCampaign(input: $input, viewer: $viewer);
            $testEmail = $this->getTestEmail(input: $input);
            $html = $this->sendEmailAndGetHTML(
                message: $this->createTestEmail(testReceipt: $testEmail, emailingCampaign: $emailingCampaign)
            );
        } catch (UserError $exception) {
            $html = null;
            $error = $exception->getMessage();
        }

        return compact('html', 'error');
    }

    public function isGranted(string $id, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        $emailCampaign = $this->findCampaignFromGlobalId(globalId: $id, viewer: $viewer);
        if (!$emailCampaign) {
            return false;
        }

        return $this->authorizationChecker->isGranted(EmailingCampaignVoter::TEST, $emailCampaign);
    }

    /**
     * @TODO : add user_locale to localize email
     */
    private function createTestEmail(
        string $testReceipt,
        EmailingCampaign $emailingCampaign
    ): TestEmailingCampaignMessage {
        return new TestEmailingCampaignMessage(recipientEmail: $testReceipt, emailingCampaign: $emailingCampaign, params: [
            'baseUrl' => $this->router->generate(name: 'app_homepage'),
            'siteUrl' => $this->router->generate(name: 'app_homepage'),
            'siteName' => $this->siteParams->getValue(key: 'global.site.fullname'),
            'unsubscribeUrl' => $this->router->generate(name: 'app_homepage'),
        ]);
    }

    private function sendEmailAndGetHTML(AbstractEmailingCampaignMessage $message): string
    {
        $this->mailerService->sendMessage(message: $message);
        $context = $message->getTemplateVars();
        $context['user_locale'] = '';

        return $this->twig->render(name: $message->getTemplate(), context: $context);
    }

    private function getTestEmail(Argument $input): string
    {
        return $input->offsetGet(offset: 'email');
    }
}
