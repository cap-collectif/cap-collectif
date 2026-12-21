<?php

declare(strict_types=1);

namespace Capco\AppBundle\Mailer\Message\Proposal;

use Capco\AppBundle\Entity\AbstractProposalVote;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;

class ProposalVoteConfirmationEmail extends AbstractExternalMessage
{
    public const SUBJECT = 'front.proposal-vote.confirmation-subject';
    public const TEMPLATE = '@CapcoMail/Proposal/voteConfirmation.html.twig';
    public const FOOTER = '';

    /**
     * @param array{siteName: string} $params
     *
     * @return array{siteName: string}
     */
    public static function getMySubjectVars(AbstractProposalVote $vote, array $params): array
    {
        return ['siteName' => $params['siteName']];
    }

    /**
     * @param array{siteName: string, baseURL: string, locale: string, proposalUrl: string, cancellationUrl: string} $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(AbstractProposalVote $vote, array $params): array
    {
        $step = $vote->getStep();
        $proposal = $vote->getProposal();
        $category = $proposal->getCategory();

        return [
            'siteName' => $params['siteName'],
            'baseUrl' => $params['baseURL'],
            'projectTitle' => $step->getProject()->getTitle(),
            'stepTitle' => $step->getTitle(),
            'endDate' => self::formatEndDate(endAt: $step->getEndAt(), locale: $params['locale']),
            'voteType' => strtolower(string: $step->getActionButtonLabel()),
            'objectType' => $proposal->getType() ?? 'proposal',
            'proposalTitle' => $proposal->getTitle(),
            'proposalMedia' => $proposal->getMedia() ?? $category?->getCategoryImage()?->getImage(),
            'proposalCategory' => $category,
            'proposalUrl' => $params['proposalUrl'],
            'cancellationUrl' => $params['cancellationUrl'],
            'withAccount' => null !== $vote->getUser(),
        ];
    }

    private static function formatEndDate(?\DateTimeInterface $endAt, string $locale): ?string
    {
        if (!$endAt) {
            return null;
        }

        $formatter = new \IntlDateFormatter( // @phpstan-ignore capcoStyle.namedArguments (The PHPStan stubs and Intl expose different parameter names.)
            $locale,
            \IntlDateFormatter::LONG,
            \IntlDateFormatter::NONE,
            $endAt->getTimezone(),
            \IntlDateFormatter::GREGORIAN,
            str_starts_with(haystack: $locale, needle: 'fr') && '1' === $endAt->format(format: 'j') ? "d'er' MMMM y" : null,
        );

        $date = datefmt_format(formatter: $formatter, datetime: $endAt->getTimestamp());

        return \is_string(value: $date) ? $date : null;
    }
}
