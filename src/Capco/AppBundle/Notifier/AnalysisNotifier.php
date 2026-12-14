<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\AssignationMessage;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\AssignationMultiMessage;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\UnassignationMessage;
use Capco\AppBundle\Mailer\Message\Proposal\Analysis\UnassignationMultiMessage;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class AnalysisNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        RouterInterface $router,
        LocaleResolver $localeResolver,
        private readonly TranslatorInterface $translator
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function onAssignation(User $analyst, array $proposals, string $roleKey): void
    {
        $this->addUrlToProposals(proposals: $proposals);

        $this->mailer->createAndSendMessage(
            type: \count(value: $proposals) > 1 ? AssignationMultiMessage::class : AssignationMessage::class,
            element: $proposals,
            params: [
                'baseUrl' => $this->getBaseUrl(),
                'projectName' => $proposals[0]->getProject()->getTitle(),
                'evaluationsUrl' => $this->getEvaluationsUrl(proposal: $proposals[0]),
                'role' => $this->translator->trans(id: $roleKey, parameters: [], domain: 'CapcoAppBundle'),
            ],
            recipient: $analyst
        );
    }

    public function onRevoke(User $analyst, array $proposals): void
    {
        $this->mailer->createAndSendMessage(
            type: \count(value: $proposals) > 1 ? UnassignationMultiMessage::class : UnassignationMessage::class,
            element: $proposals,
            params: [
                'baseUrl' => $this->getBaseUrl(),
                'projectName' => $proposals[0]->getProject()->getTitle(),
            ],
            recipient: $analyst
        );
    }

    protected function getBaseUrl(): string
    {
        return $this->router->generate(name: 'app_homepage', parameters: [], referenceType: UrlGeneratorInterface::ABSOLUTE_URL);
    }

    private function addUrlToProposals(array &$proposals): void
    {
        foreach ($proposals as $proposal) {
            $proposal->url = $this->getProposalUrl(proposal: $proposal);
        }
    }

    private function getProposalUrl(Proposal $proposal): string
    {
        if ($proposal->getStep() && $proposal->getProject()) {
            return $this->router->generate(
                name: 'app_project_show_proposal',
                parameters: [
                    'proposalSlug' => $proposal->getSlug(),
                    'stepSlug' => $proposal->getStep()->getSlug(),
                    'projectSlug' => $proposal
                        ->getStep()
                        ->getProject()
                        ->getSlug(),
                ],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            );
        }

        return $this->getBaseUrl();
    }

    private function getEvaluationsUrl(Proposal $proposal): string
    {
        if ($proposal->getStep() && $proposal->getProject()) {
            $url = $this->router->generate(
                name: 'user_analysis_project',
                parameters: [
                    'projectSlug' => $proposal
                        ->getStep()
                        ->getProject()
                        ->getSlug(),
                ],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            );
        } else {
            $url = $this->router->generate(
                name: 'user_evaluations',
                parameters: [],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            );
        }

        if ('' === $url) {
            $url = $this->getBaseUrl();
        }

        return $url;
    }
}
