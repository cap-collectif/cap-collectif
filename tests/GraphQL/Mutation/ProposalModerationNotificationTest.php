<?php

declare(strict_types=1);

namespace Capco\Tests\GraphQL\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Message\ProposalModerationDecisionEmailMessage;
use Capco\Tests\IdentityWebTestCase;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Messenger\Transport\InMemoryTransport;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class ProposalModerationNotificationTest extends IdentityWebTestCase
{
    /** @dataProvider cases */
    public function testNotificationKeepsItsExistingRule(bool $snapshot, bool $enabled, bool $initial, string $status, bool $notified): void
    {
        $admin = $this->account();
        $admin->addRole(role: 'ROLE_ADMIN');
        $author = $this->account();
        $form = $this->em->find(className: ProposalForm::class, id: 'priorModerationForm');
        self::assertNotNull($form);
        $form->getStep()->setIsProposalModerationEnabled(isProposalModerationEnabled: $enabled);
        $proposal = (new Proposal())
            ->setTitle(title: 'Moderation notification')
            ->setSlug(slug: 'moderation-notification-' . bin2hex(string: random_bytes(length: 8)))
            ->setProposalForm(proposalForm: $form)
            ->setAuthor(author: $author)
        ;
        $this->em->persist($proposal);
        $this->em->flush();
        $proposal->setRequiresPriorModeration(requiresPriorModeration: $snapshot);
        if ($initial) {
            $proposal->unpublish();
        } else {
            $proposal->setPublishedAt(publishedAt: new \DateTime());
        }
        $this->em->flush();
        $this->browser->loginUser(user: $admin, firewallContext: 'main');
        $transport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.async', service: $transport);
        $this->mailer->expects(self::never())->method('createAndSendMessage');

        $data = $this->graphql(query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }', variables: [
            'input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => $status,
                'trashedReason' => 'Reason',
                'expectedModeratedAt' => null,
                'expectedUpdatedAt' => $proposal->getUpdatedAt()?->format(format: \DATE_ATOM),
            ],
        ]);

        self::assertSame($status, $data['changeProposalPublicationStatus']['proposal']['publicationStatus']);
        $sent = $transport->getSent();
        self::assertCount($notified ? 1 : 0, $sent);
        if ($notified) {
            self::assertInstanceOf(ProposalModerationDecisionEmailMessage::class, $sent[0]->getMessage());
            self::assertSame($status, $sent[0]->getMessage()->publicationStatus);
        }
    }

    /** @return iterable<string, array{bool, bool, bool, string, bool}> */
    public static function cases(): iterable
    {
        yield 'visible refusal after disabled moderation' => [true, false, false, 'TRASHED', true];

        yield 'initial hidden refusal after disabled moderation' => [true, false, true, 'TRASHED_NOT_VISIBLE', true];

        yield 'later hidden refusal after enabled moderation' => [true, true, false, 'TRASHED_NOT_VISIBLE', true];

        yield 'visible refusal for a proposal deposited before enabled moderation' => [false, true, false, 'TRASHED', false];
    }
}
