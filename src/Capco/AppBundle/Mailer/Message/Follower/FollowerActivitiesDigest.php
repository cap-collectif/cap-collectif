<?php

namespace Capco\AppBundle\Mailer\Message\Follower;

use Capco\AppBundle\Enum\StatusColor;

/**
 * Builds the view model of the daily summary sent to followers from the raw user activities.
 */
final class FollowerActivitiesDigest
{
    public const MAX_PROPOSALS = 5;
    public const MAX_POSTS = 3;
    public const POST_ABSTRACT_MAX_LENGTH = 95;
    public const DEFAULT_PRIMARY_COLOR = '#006CE0';
    public const DEFAULT_PRIMARY_TEXT_COLOR = '#FFFFFF';

    public const BUTTON_PRIMARY = 'primary';
    public const BUTTON_SECONDARY = 'secondary';
    public const BUTTON_TERTIARY = 'tertiary';

    // Tag colors from the design system: [background, text, dark mode background, dark mode text].
    private const STATUS_TAG_COLORS = [
        StatusColor::SUCCESS => ['#E4F9E9', '#165A26', '#165A26', '#E4F9E9'],
        StatusColor::WARNING => ['#FFF3E0', '#704300', '#704300', '#FFF3E0'],
        StatusColor::CAUTION => ['#FFF7E0', '#705400', '#705400', '#FFF7E0'],
        StatusColor::INFO => ['#E0EFFF', '#003670', '#003670', '#E0EFFF'],
        StatusColor::DANGER => ['#FAE5E7', '#5F1119', '#5F1119', '#FAE5E7'],
        StatusColor::NORMAL => ['#E8EBED', '#545E68', '#545E68', '#E8EBED'],
    ];

    /**
     * @param array<string, array<string, mixed>> $userProjects
     *
     * @return array<string, mixed>
     */
    public static function build(
        array $userProjects,
        ?string $primaryColor = null,
        ?string $primaryTextColor = null
    ): array {
        $colors = self::getColors(primaryColor: $primaryColor, primaryTextColor: $primaryTextColor);
        $transform = static fn (array $project): int => \count(value: $project['proposals'] ?? []);

        $mappedUserProjects = [];

        foreach ($userProjects as $key => $project2) {
            $mappedUserProjects[$key] = $transform(project: $project2);
        }

        $proposalCount = array_sum(
            array: $mappedUserProjects
        );
        $isSingleProposal = 1 === $proposalCount;
        $displayedProposalCount = 0;
        $projects = [];

        foreach ($userProjects as $project) {
            $proposals = [];
            foreach ($project['proposals'] ?? [] as $proposal) {
                if ($displayedProposalCount >= self::MAX_PROPOSALS) {
                    break;
                }
                $proposals[] = self::buildProposal(proposal: $proposal, isSingleProposal: $isSingleProposal);
                ++$displayedProposalCount;
            }
            $opinions = array_values(array: $project['opinions'] ?? []);

            if ([] === $proposals && [] === $opinions) {
                continue;
            }

            $projects[] = [
                'title' => $project['projectTitle'] ?? '',
                'proposals' => $proposals,
                'opinions' => $opinions,
            ];
        }

        return [
            'projects' => $projects,
            'proposalCount' => $proposalCount,
            'hiddenProposalCount' => $proposalCount - $displayedProposalCount,
            'colors' => $colors,
            'tagColors' => self::getTagColors(colors: $colors),
        ];
    }

    /**
     * @param array<string, mixed> $proposal
     *
     * @return array<string, mixed>
     */
    private static function buildProposal(array $proposal, bool $isSingleProposal): array
    {
        $votes = (int) ($proposal['votes'] ?? 0);
        $comments = (int) ($proposal['comments'] ?? 0);
        $hasOfficialResponse = ($proposal['officialResponses'] ?? 0) > 0;
        $posts = array_values(array: $proposal['posts'] ?: []);
        $step = $proposal['lastStep'] ?? false;
        $isOnlyComments = $comments > 0 && 0 === $votes && !$step && !$hasOfficialResponse && [] === $posts;
        $isOnlyOfficialResponse = $hasOfficialResponse && 0 === $votes && 0 === $comments && !$step && [] === $posts;

        $transform = static fn (array $post): array => ['abstract' => self::truncate(text: $post['abstract'])] + $post;

        $posts2 = [];

        foreach (\array_slice(array: $posts, offset: 0, length: self::MAX_POSTS) as $key => $post) {
            $posts2[$key] = $transform(post: $post);
        }

        return [
            'title' => $proposal['title'],
            'link' => $proposal['link'],
            'image' => $proposal['image'] ?? null,
            'category' => $proposal['category'] ?? null,
            'votes' => $votes,
            'comments' => $comments,
            'step' => $step
                ? [
                    'title' => $step['titleStep'],
                    'tag' => $step['sName']
                        ? [
                            'label' => $step['sName'],
                            'variant' => self::getStatusTagVariant(statusColor: $step['sColor'] ?? null),
                        ]
                        : null,
                ]
                : null,
            'hasOfficialResponse' => $hasOfficialResponse,
            // Primary when the official response is the only news of the proposal.
            'officialResponseButton' => $isOnlyOfficialResponse ? self::BUTTON_PRIMARY : self::BUTTON_SECONDARY,
            'posts' => $posts2,
            'postCount' => \count(value: $posts),
            'hiddenPostCount' => max(0, \count(value: $posts) - self::MAX_POSTS),
            // The official response button replaces the end button.
            'endButton' => $hasOfficialResponse
                ? null
                : [
                    'label' => $isOnlyComments
                        ? 'email.follower-activities.read-comments'
                        : 'email.follower-activities.see-proposal',
                    'variant' => $isSingleProposal ? self::BUTTON_PRIMARY : self::BUTTON_TERTIARY,
                ],
        ];
    }

    private static function getStatusTagVariant(?string $statusColor): string
    {
        return StatusColor::PRIMARY === $statusColor || isset(self::STATUS_TAG_COLORS[$statusColor])
            ? (string) $statusColor
            : StatusColor::NORMAL;
    }

    /**
     * @param array<string, string> $colors
     *
     * @return array<string, array{background: string, color: string, darkBackground: string, darkColor: string}>
     */
    private static function getTagColors(array $colors): array
    {
        $tagColors = [];
        foreach (self::STATUS_TAG_COLORS as $variant => [$background, $color, $darkBackground, $darkColor]) {
            $tagColors[$variant] = [
                'background' => $background,
                'color' => $color,
                'darkBackground' => $darkBackground,
                'darkColor' => $darkColor,
            ];
        }
        $tagColors[StatusColor::PRIMARY] = [
            'background' => self::mix(color: $colors['primary'], target: '#FFFFFF', ratio: 0.85),
            'color' => self::mix(color: $colors['primary'], target: '#000000', ratio: 0.5),
            'darkBackground' => self::mix(color: $colors['primary'], target: '#000000', ratio: 0.5),
            'darkColor' => self::mix(color: $colors['primary'], target: '#FFFFFF', ratio: 0.85),
        ];

        return $tagColors;
    }

    /**
     * @return array<string, string>
     */
    private static function getColors(?string $primaryColor, ?string $primaryTextColor): array
    {
        $primary = self::isHexColor(color: $primaryColor) ? $primaryColor : self::DEFAULT_PRIMARY_COLOR;

        return [
            'primary' => $primary,
            'primaryText' => self::isHexColor(color: $primaryTextColor) ? $primaryTextColor : self::DEFAULT_PRIMARY_TEXT_COLOR,
            // Lighter primary keeps links and buttons readable on dark backgrounds.
            'primaryDark' => self::mix(color: $primary, target: '#FFFFFF', ratio: 0.6),
        ];
    }

    private static function isHexColor(?string $color): bool
    {
        return null !== $color && 1 === preg_match(pattern: '/^#[0-9a-fA-F]{6}$/', subject: $color);
    }

    /**
     * Mixes $color with $target, $ratio being the share of $target.
     */
    private static function mix(string $color, string $target, float $ratio): string
    {
        $transform = static fn (int $offset): int => (int) round(
            num: hexdec(hex_string: substr(string: $color, offset: $offset, length: 2)) * (1 - $ratio) + hexdec(hex_string: substr(string: $target, offset: $offset, length: 2)) * $ratio
        );

        $channels = [];

        foreach ([1, 3, 5] as $key => $offset) {
            $channels[$key] = $transform(offset: $offset);
        }

        return vsprintf(format: '#%02X%02X%02X', values: $channels);
    }

    private static function truncate(string $text): string
    {
        $text = trim(string: (string) preg_replace(pattern: '/\s+/u', replacement: ' ', subject: html_entity_decode(string: $text, flags: \ENT_QUOTES | \ENT_HTML5)));
        if (mb_strlen(string: $text) <= self::POST_ABSTRACT_MAX_LENGTH) {
            return $text;
        }
        $truncated = mb_substr(string: $text, start: 0, length: self::POST_ABSTRACT_MAX_LENGTH);
        $lastSpace = mb_strrpos(haystack: $truncated, needle: ' ');

        return rtrim(string: false !== $lastSpace ? mb_substr(string: $truncated, start: 0, length: $lastSpace) : $truncated, characters: ' ,;:.') . '…';
    }
}
