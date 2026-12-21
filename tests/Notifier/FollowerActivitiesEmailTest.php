<?php

namespace Capco\Tests\Notifier;

use Capco\AppBundle\Enum\StatusColor;
use Capco\AppBundle\Model\UserActivity;
use Capco\AppBundle\Notifier\FollowerNotifier;
use Capco\Tests\Command\MailerSnapshotCommandTestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Renders the real follower summary template for each designed use case with an in-memory
 * mail transport; set UPDATE_EMAIL_SNAPSHOTS=1 to regenerate the snapshots.
 */
class FollowerActivitiesEmailTest extends MailerSnapshotCommandTestCase
{
    private const SNAPSHOT_DIRECTORY = 'follower_activities/';
    private const IMAGE = 'https://capco.test/media/default/0001/01/proposal.jpg';
    private const POST_IMAGE = 'https://capco.test/media/default/0001/01/post.jpg';

    /**
     * @dataProvider useCases
     *
     * @param array<string, array<string, mixed>> $userProjects
     * @param list<string>                        $expectedFragments
     */
    public function testSummaryMatchesSnapshot(
        array $userProjects,
        string $snapshot,
        array $expectedFragments = []
    ): void {
        $emails = $this->captureEmails();
        $notifier = self::getContainer()->get(id: FollowerNotifier::class);
        self::assertInstanceOf(FollowerNotifier::class, $notifier);
        $notifier->setSendAt(relativeTime: '2017-10-02');

        $notifier->onReportActivities(userActivity: $this->userActivity(userProjects: $userProjects));

        self::assertCount(1, $emails->messages);
        $message = $emails->messages[0];
        foreach ($expectedFragments as $fragment) {
            self::assertStringContainsString($fragment, (string) $message->getHtmlBody());
        }

        if ('1' === getenv(name: 'UPDATE_EMAIL_SNAPSHOTS')) {
            $this->updateEmailSnapshot(message: $message, snapshotFilename: self::SNAPSHOT_DIRECTORY . $snapshot);
        }

        $this->assertEmailMatchesSnapshot(message: $message, snapshotFilename: self::SNAPSHOT_DIRECTORY . $snapshot);
    }

    /**
     * @return iterable<string, array{0: array<string, array<string, mixed>>, 1: string, 2?: list<string>}>
     */
    public static function useCases(): iterable
    {
        yield 'two projects with several proposals' => [
            [
                'project1' => self::project(title: 'Vos solutions pour la vie étudiante', proposals: [
                    self::proposal(title: 'EcoCorpo', activities: [
                        'votes' => 8,
                        'comments' => 3,
                        'posts' => [self::post(title: 'Eco Corpo s’agrandit !', isPublishedByProposalAuthor: true)],
                    ]),
                    self::proposal(title: 'Une recyclerie de vélos sur le campus', activities: [
                        'votes' => 5,
                        'posts' => [self::post(title: 'Premier atelier de réparation ce jeudi', isPublishedByProposalAuthor: true)],
                    ]),
                    self::proposal(title: 'Une bibliothèque d’objets partagés', activities: [
                        'votes' => 12,
                        'comments' => 4,
                        'lastStep' => self::step(title: 'Vote', statusName: 'Retenue', statusColor: StatusColor::SUCCESS),
                    ]),
                ]),
                'project2' => self::project(title: 'Budget participatif des lycées', proposals: [
                    self::proposal(title: 'Un jardin partagé au lycée', activities: [
                        'lastStep' => self::step(title: 'Réalisation', statusName: 'En cours', statusColor: StatusColor::WARNING),
                        'officialResponses' => 1,
                        'posts' => [self::post(title: 'Les premiers bacs de culture sont installés', isPublishedByProposalAuthor: false)],
                    ]),
                ]),
            ],
            'two_projects.html',
            ['email.follower-activities.see-proposal', 'email.follower-activities.read-response'],
        ];

        yield 'only news' => [
            ['project1' => self::project(title: 'Projet', proposals: [self::proposal(title: 'Proposition', activities: ['posts' => [self::post(title: 'Actualité', isPublishedByProposalAuthor: true)]])])],
            'only_news.html',
        ];

        yield 'only official response' => [
            ['project1' => self::project(title: 'Projet', proposals: [self::proposal(title: 'Proposition', activities: ['officialResponses' => 1])])],
            'only_official_response.html',
        ];

        yield 'only step change' => [
            ['project1' => self::project(title: 'Projet', proposals: [
                self::proposal(title: 'Proposition', activities: ['lastStep' => self::step(title: 'Vote', statusName: 'Retenue', statusColor: StatusColor::SUCCESS)]),
            ])],
            'only_step.html',
        ];

        yield 'only votes' => [
            ['project1' => self::project(title: 'Projet', proposals: [self::proposal(title: 'Proposition', activities: ['votes' => 1])])],
            'only_votes.html',
        ];

        yield 'only comments' => [
            ['project1' => self::project(title: 'Projet', proposals: [self::proposal(title: 'Proposition', activities: ['comments' => 2])])],
            'only_comments.html',
            ['email.follower-activities.read-comments'],
        ];

        yield 'all activities' => [
            ['project1' => self::project(title: 'Projet', proposals: [
                self::proposal(title: 'Proposition', activities: [
                    'votes' => 2,
                    'comments' => 1,
                    'lastStep' => self::step(title: 'Vote', statusName: 'Retenue', statusColor: StatusColor::SUCCESS),
                    'officialResponses' => 1,
                    'posts' => [self::post(title: 'Actualité du porteur', isPublishedByProposalAuthor: true), self::post(title: 'Actualité de l’administrateur', isPublishedByProposalAuthor: false)],
                ]),
            ])],
            'all_activities.html',
        ];

        $transform = static fn (int $index): array => self::post(title: "Actualité {$index}", isPublishedByProposalAuthor: true);

        $posts = [];

        foreach (range(start: 1, end: 5) as $key => $index2) {
            $posts[$key] = $transform(index: $index2);
        }

        yield 'more than three news' => [
            ['project1' => self::project(title: 'Projet', proposals: [
                self::proposal(title: 'Proposition', activities: [
                    'posts' => $posts,
                ]),
            ])],
            'more_than_three_news.html',
            ['email.follower-activities.see-other-news {&quot;num&quot;:2}'],
        ];

        yield 'news without image' => [
            ['project1' => self::project(title: 'Projet', proposals: [
                self::proposal(title: 'Proposition', activities: ['posts' => [self::post(title: 'Distribution décalée à jeudi', isPublishedByProposalAuthor: true, image: null)]]),
            ])],
            'news_without_image.html',
            ['news-placeholder.png'],
        ];

        yield 'proposals without image' => [
            ['project1' => self::project(title: 'Projet', proposals: [
                self::proposal(title: 'Avec catégorie', activities: [
                    'votes' => 1,
                    'image' => null,
                    'category' => ['color' => '#317E5B', 'icon' => 'recycle'],
                ]),
                self::proposal(title: 'Sans catégorie', activities: ['votes' => 1, 'image' => null]),
            ])],
            'proposals_without_image.html',
            ['category/recycle.png'],
        ];

        $transform = static fn (?string $color): array => self::proposal(
            title: "Statut {$color}",
            activities: ['lastStep' => self::step(title: 'Vote', statusName: null === $color ? null : "Statut {$color}", statusColor: $color)]
        );

        $mappedValues = [];

        foreach ([StatusColor::SUCCESS, StatusColor::WARNING, StatusColor::INFO, StatusColor::DANGER, StatusColor::NORMAL] as $color) {
            $mappedValues[] = $transform(color: $color);
        }

        yield 'step statuses' => [
            ['project1' => self::project(title: 'Projet', proposals: $mappedValues)],
            'step_statuses.html',
            ['tag tag-success', 'tag tag-warning', 'tag tag-info', 'tag tag-danger', 'tag tag-default'],
        ];

        yield 'step with primary status and without status' => [
            ['project1' => self::project(title: 'Projet', proposals: [
                self::proposal(title: 'Statut primaire', activities: ['lastStep' => self::step(title: 'Vote', statusName: 'Primaire', statusColor: StatusColor::PRIMARY)]),
                self::proposal(title: 'Sans statut', activities: ['lastStep' => self::step(title: 'Vote', statusName: null, statusColor: null)]),
            ])],
            'step_primary_and_without_status.html',
            ['tag tag-primary'],
        ];

        $transform = static fn (int $index): array => self::proposal(title: "Proposition {$index}", activities: ['votes' => 1]);

        $mappedValues2 = [];

        foreach (range(start: 1, end: 4) as $index2) {
            $mappedValues2[] = $transform(index: $index2);
        }

        $transform = static fn (int $index): array => self::proposal(title: "Proposition {$index}", activities: ['votes' => 1]);

        $mappedValues3 = [];

        foreach (range(start: 5, end: 8) as $index2) {
            $mappedValues3[] = $transform(index: $index2);
        }

        yield 'more than five proposals' => [
            [
                'project1' => self::project(title: 'Projet 1', proposals: $mappedValues2),
                'project2' => self::project(title: 'Projet 2', proposals: $mappedValues3),
            ],
            'more_than_five_proposals.html',
            ['email.follower-activities.other-proposals {&quot;num&quot;:3}'],
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $userProjects
     */
    private function userActivity(array $userProjects): UserActivity
    {
        return (new UserActivity())
            ->setId(id: 'user5')
            ->setUsername(username: 'Camille')
            ->setEmail(email: 'camille@test.com')
            ->setLocale(locale: 'fr-FR')
            ->setUrlManagingFollowings(urlManagingFollowings: 'https://capco.test/profile/followings/token')
            ->setUserProjects(userProjects: $userProjects)
        ;
    }

    /**
     * @param list<array<string, mixed>> $proposals
     *
     * @return array<string, mixed>
     */
    private static function project(string $title, array $proposals): array
    {
        $indexedProposals = [];
        foreach ($proposals as $index => $proposal) {
            $indexedProposals["proposal{$index}"] = $proposal;
        }

        return ['projectTitle' => $title, 'proposals' => $indexedProposals];
    }

    /**
     * @param array<string, mixed> $activities
     *
     * @return array<string, mixed>
     */
    private static function proposal(string $title, array $activities): array
    {
        return $activities + [
            'title' => $title,
            'link' => 'https://capco.test/project/projet/collect/collecte/proposals/' . md5(string: $title),
            'image' => self::IMAGE,
            'category' => null,
            'votes' => 0,
            'comments' => 0,
            'lastStep' => false,
            'officialResponses' => 0,
            'posts' => false,
        ];
    }

    /**
     * @return array{titleStep: string, sName: ?string, sColor: ?string}
     */
    private static function step(string $title, ?string $statusName, ?string $statusColor): array
    {
        return ['titleStep' => $title, 'sName' => $statusName, 'sColor' => $statusColor];
    }

    /**
     * @return array<string, mixed>
     */
    private static function post(string $title, bool $isPublishedByProposalAuthor, ?string $image = self::POST_IMAGE): array
    {
        return [
            'title' => $title,
            'abstract' => 'Après le succès de la première distribution, Eco Corpo passe à cinquante paniers par semaine dès la rentrée.',
            'link' => 'https://capco.test/blog/' . md5(string: $title),
            'image' => $image,
            'authorName' => $isPublishedByProposalAuthor ? 'AEST' : 'La Région Citoyenne',
            'isPublishedByProposalAuthor' => $isPublishedByProposalAuthor,
        ];
    }
}
