<?php

namespace Capco\Tests\Controller;

use Capco\AppBundle\Elasticsearch\ElasticsearchDoctrineListener;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Service\Encryptor;
use Capco\UserBundle\Controller\ConfirmationController;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Calls the confirmation action directly instead of observing the confirmation HTTP response
 * and persisted effects.
 */
class ConfirmationControllerTest extends KernelTestCase
{
    public function testKeepsProposalResponsesWhenConfirmingAnExistingParticipantEmail(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $em = $container->get(id: 'doctrine')->getManager();
        $connection = $em->getConnection();
        $connection->beginTransaction();

        $listener = $container->get(id: ElasticsearchDoctrineListener::class);
        $em->getEventManager()->removeEventListener($listener->getSubscribedEvents(), $listener);
        $container->set(id: Indexer::class, service: $this->createMock(Indexer::class));

        try {
            $existingParticipant = $em->find(Participant::class, 'participant1');
            self::assertInstanceOf(Participant::class, $existingParticipant);
            self::assertFalse($existingParticipant->getReplies()->isEmpty());
            $existingParticipant->setConfirmationToken(confirmationToken: null);

            $participant = (new Participant())
                ->setToken(token: 'proposal-confirmation-test')
                ->setConfirmationToken(confirmationToken: 'proposal-confirmation-test')
                ->setNewEmailConfirmationToken(newEmailConfirmationToken: 'proposal-confirmation-test')
                ->setNewEmailToConfirm(newEmailToConfirm: $existingParticipant->getEmail())
            ;
            $em->persist($participant);

            $proposal = $em->find(Proposal::class, 'proposal2');
            self::assertInstanceOf(Proposal::class, $proposal);
            $proposal->setContributor(contributor: $participant);
            $participant->addProposal(proposal: $proposal);
            foreach ($proposal->getResponses() as $response) {
                $response->setContributor($participant);
            }
            $em->flush();
            $participantId = $participant->getId();

            $responsesBeforeConfirmation = $connection->fetchAllAssociative(
                'SELECT id, value FROM response WHERE proposal_id = ? ORDER BY id',
                [$proposal->getId()]
            );
            self::assertNotEmpty($responsesBeforeConfirmation);

            $encryptor = $container->get(id: Encryptor::class);
            $request = new Request(query: [
                'participationCookies' => $encryptor->encryptData(json_encode(value: [
                    'replyCookie' => null,
                    'participantCookie' => $encryptor->encryptData(base64_encode(string: $participant->getToken())),
                ], flags: \JSON_THROW_ON_ERROR)),
            ]);
            $controller = $container->get(id: ConfirmationController::class);
            $response = $controller->confirmEmailParticipantAction($request, 'proposal-confirmation-test');

            self::assertTrue($response->isRedirection());
            self::assertSame($existingParticipant, $proposal->getParticipant());
            self::assertSame(
                $responsesBeforeConfirmation,
                $connection->fetchAllAssociative(
                    'SELECT id, value FROM response WHERE proposal_id = ? ORDER BY id',
                    [$proposal->getId()]
                ),
                'Confirming an existing email must preserve the proposal custom field responses.'
            );
            self::assertSame(
                [$existingParticipant->getId()],
                $connection->fetchFirstColumn(
                    'SELECT DISTINCT participant_id FROM response WHERE proposal_id = ?',
                    [$proposal->getId()]
                )
            );
            self::assertFalse($connection->fetchOne('SELECT id FROM participant WHERE id = ?', [$participantId]));
        } finally {
            $connection->rollBack();
            $em->clear();
        }
    }
}
