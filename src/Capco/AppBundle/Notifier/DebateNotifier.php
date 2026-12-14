<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\AppBundle\Entity\Debate\DebateVoteToken;
use Capco\AppBundle\Enum\ForOrAgainstType;
use Capco\AppBundle\GraphQL\Resolver\Debate\DebateUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\Media\MediaUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Debate\DebateArgumentConfirmationMessage;
use Capco\AppBundle\Mailer\Message\Debate\DebateLaunch;
use Capco\AppBundle\Mailer\Message\Debate\DebateReminder;
use Capco\AppBundle\Repository\DebateVoteRepository;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class DebateNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        RouterInterface $router,
        LocaleResolver $localeResolver,
        private readonly DebateUrlResolver $debateUrlResolver,
        private readonly MediaUrlResolver $mediaUrlResolver,
        private readonly DebateVoteRepository $debateVoteRepository
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function sendDebateInvitation(DebateVoteToken $voteToken, bool $isReminder = false): void
    {
        $this->mailer->createAndSendMessage(
            type: $isReminder ? DebateReminder::class : DebateLaunch::class,
            element: $voteToken,
            params: [
                'organizationName' => $this->siteParams->getValue(key: 'global.site.organization_name'),
                'debateUrl' => $this->debateUrlResolver->__invoke(debate: $voteToken->getDebate()),
                'coverUrl' => $this->getCoverUrl(debate: $voteToken->getDebate()),
                'forUrl' => $this->router->generate(
                    name: 'capco_app_debate_vote_by_token',
                    parameters: ['token' => $voteToken->getToken(), 'value' => ForOrAgainstType::FOR],
                    referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                ),
                'againstUrl' => $this->router->generate(
                    name: 'capco_app_debate_vote_by_token',
                    parameters: ['token' => $voteToken->getToken(), 'value' => ForOrAgainstType::AGAINST],
                    referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                ),
                'forAuthorImgUrl' => $this->getOpinionAuthorImgUrl(
                    opinion: $voteToken->getDebate()->getForOpinion()
                ),
                'againstAuthorImgUrl' => $this->getOpinionAuthorImgUrl(
                    opinion: $voteToken->getDebate()->getAgainstOpinion()
                ),
                'participantsCount' => $this->getParticipantsCount(debate: $voteToken->getDebate()),
            ],
            recipient: $voteToken->getUser()
        );
    }

    public function sendArgumentConfirmation(DebateAnonymousArgument $argument): void
    {
        $this->mailer->createAndSendMessage(
            type: DebateArgumentConfirmationMessage::class,
            element: $argument,
            params: [
                'organizationName' => $this->siteParams->getValue(key: 'global.site.organization_name'),
                'confirmationUrl' => $this->router->generate(
                    name: 'capco_app_debate_publish_argument',
                    parameters: ['token' => $argument->getToken()],
                    referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                ),
            ],
            recipient: (new User())->setEmail(email: $argument->getEmail())
        );
    }

    private function getParticipantsCount(Debate $debate): int
    {
        return $this->debateVoteRepository->countByDebate(debate: $debate);
    }

    private function getCoverUrl(Debate $debate): ?string
    {
        if (
            $debate->getStep()
            && $debate->getStep()->getProject()
            && $debate
                ->getStep()
                ->getProject()
                ->getCover()
        ) {
            return $this->mediaUrlResolver->__invoke(
                media: $debate
                    ->getStep()
                    ->getProject()
                    ->getCover()
            );
        }

        return null;
    }

    private function getOpinionAuthorImgUrl(?DebateOpinion $opinion): ?string
    {
        if ($opinion && $opinion->getAuthor() && $opinion->getAuthor()->getMedia()) {
            return $this->mediaUrlResolver->__invoke(media: $opinion->getAuthor()->getMedia());
        }

        return null;
    }
}
