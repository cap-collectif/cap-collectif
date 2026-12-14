<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Mutation\AddProposalsFromCsvMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Import\ImportProposalsFromCsv;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\Tests\phpspec\MockHelper\GraphQLMock;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class AddProposalsFromCsvMutationSpec extends ObjectBehavior
{
    use GraphQLMock;

    public function let(
        ProposalFormRepository $proposalFormRepository,
        LoggerInterface $logger,
        ImportProposalsFromCsv $importProposalsFromCsv,
        ConnectionBuilderInterface $connectionBuilder,
        MediaRepository $mediaRepository,
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        AuthorizationCheckerInterface $authorizationChecker
    ) {
        $this->beConstructedWith(
            $proposalFormRepository,
            $logger,
            $importProposalsFromCsv,
            $connectionBuilder,
            $mediaRepository,
            $em,
            $globalIdResolver,
            $authorizationChecker
        );
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(AddProposalsFromCsvMutation::class);
    }

    public function it_return_an_error_proposal_form_not_found(
        Arg $input,
        MediaRepository $mediaRepository,
        Media $media,
        ImportProposalsFromCsv $importProposalsFromCsv,
        ProposalFormRepository $proposalFormRepository,
        ConnectionInterface $connection,
        ConnectionBuilderInterface $connectionBuilder,
        User $viewer
    ) {
        $this->getMockedGraphQLArgumentFormatted(argument: $input);

        $viewer->isOnlyProjectAdmin()->willReturn(false);
        $input->offsetGet(offset: 'csvToImport')->willReturn('MediaUUID');
        $media->getProviderReference()->willReturn('filename.csv');
        $mediaRepository->find(id: 'MediaUUID')->willReturn($media);
        $importProposalsFromCsv
            ->setFilePath(filePath: '/public/media/default/0001/01/filename.csv')
            ->shouldBeCalled()
        ;

        $input->offsetGet(offset: 'delimiter')->willReturn(';');
        $importProposalsFromCsv->setDelimiter(delimiter: ';')->shouldBeCalled();

        $input->offsetGet(offset: 'proposalFormId')->willReturn('badUUID');
        $proposalFormRepository->find(id: 'badUUID')->willReturn(null);
        $connection->setTotalCount(totalCount: 0)->shouldBeCalled();

        $connectionBuilder
            ->connectionFromArray(array: [], args: Argument::type(type: Arg::class))
            ->willReturn($connection)
            ->shouldBeCalled()
        ;
        $fail = [
            'importableProposals' => 0,
            'importedProposals' => $connection,
            'importedProposalsArray' => [],
            'badLines' => [],
            'lineErrors' => [],
            'duplicates' => [],
            'mandatoryMissing' => [],
            'errorCode' => 'PROPOSAL_FORM_NOT_FOUND',
        ];

        $this->__invoke($input, $viewer)->shouldReturn($fail);
    }

    public function it_return_an_error_file_is_empty(
        Arg $input,
        MediaRepository $mediaRepository,
        Media $media,
        ImportProposalsFromCsv $importProposalsFromCsv,
        ProposalForm $proposalForm,
        ProposalFormRepository $proposalFormRepository,
        CollectStep $step,
        ConnectionInterface $connection,
        ConnectionBuilderInterface $connectionBuilder,
        User $viewer
    ) {
        $this->getMockedGraphQLArgumentFormatted(argument: $input);

        $viewer->isOnlyProjectAdmin()->willReturn(false);

        $input->offsetGet(offset: 'csvToImport')->willReturn('MediaUUID');
        $media->getProviderReference()->willReturn('filename.csv');
        $mediaRepository->find(id: 'MediaUUID')->willReturn($media);
        $importProposalsFromCsv
            ->setFilePath(filePath: '/public/media/default/0001/01/filename.csv')
            ->shouldBeCalled()
        ;

        $input->offsetGet(offset: 'delimiter')->willReturn(';');
        $input->offsetGet(offset: 'dryRun')->willReturn(false);
        $importProposalsFromCsv->setDelimiter(delimiter: ';')->shouldBeCalled();

        $input->offsetGet(offset: 'proposalFormId')->willReturn('badUUID');
        $proposalFormRepository->find(id: 'badUUID')->willReturn($proposalForm);

        $importProposalsFromCsv->setProposalForm(proposalForm: $proposalForm)->shouldBeCalled();
        $proposalForm->getStep()->willReturn($step);
        $importProposalsFromCsv
            ->import(dryRun: false, skipDuplicateLines: true, isCli: false)
            ->willThrow(new \RuntimeException(message: 'EMPTY_FILE'))
        ;
        $connection->setTotalCount(totalCount: 0)->shouldBeCalled();

        $connectionBuilder
            ->connectionFromArray(array: [], args: Argument::type(type: Arg::class))
            ->willReturn($connection)
            ->shouldBeCalled()
        ;

        $fail = [
            'importableProposals' => 0,
            'importedProposals' => $connection,
            'importedProposalsArray' => [],
            'badLines' => [],
            'lineErrors' => [],
            'duplicates' => [],
            'mandatoryMissing' => [],
            'errorCode' => 'EMPTY_FILE',
        ];

        $this->__invoke($input, $viewer)->shouldReturn($fail);
    }

    public function it_return_an_error_bad_data_model(
        Arg $input,
        MediaRepository $mediaRepository,
        Media $media,
        ImportProposalsFromCsv $importProposalsFromCsv,
        ProposalForm $proposalForm,
        ProposalFormRepository $proposalFormRepository,
        CollectStep $step,
        ConnectionInterface $connection,
        ConnectionBuilderInterface $connectionBuilder,
        User $viewer
    ) {
        $this->getMockedGraphQLArgumentFormatted(argument: $input);

        $viewer->isOnlyProjectAdmin()->willReturn(false);

        $input->offsetGet(offset: 'csvToImport')->willReturn('MediaUUID');
        $media->getProviderReference()->willReturn('filename.csv');
        $mediaRepository->find(id: 'MediaUUID')->willReturn($media);
        $importProposalsFromCsv
            ->setFilePath(filePath: '/public/media/default/0001/01/filename.csv')
            ->shouldBeCalled()
        ;

        $input->offsetGet(offset: 'delimiter')->willReturn(';');
        $input->offsetGet(offset: 'dryRun')->willReturn(false);
        $importProposalsFromCsv->setDelimiter(delimiter: ';')->shouldBeCalled();

        $input->offsetGet(offset: 'proposalFormId')->willReturn('badUUID');
        $proposalFormRepository->find(id: 'badUUID')->willReturn($proposalForm);

        $importProposalsFromCsv->setProposalForm(proposalForm: $proposalForm)->shouldBeCalled();
        $proposalForm->getStep()->willReturn($step);
        $importProposalsFromCsv
            ->import(dryRun: false, skipDuplicateLines: true, isCli: false)
            ->willThrow(new \RuntimeException(message: 'BAD_DATA_MODEL'))
        ;

        $connection->setTotalCount(totalCount: 0)->shouldBeCalled();

        $connectionBuilder
            ->connectionFromArray(array: [], args: Argument::type(type: Arg::class))
            ->willReturn($connection)
            ->shouldBeCalled()
        ;

        $fail = [
            'importableProposals' => 0,
            'importedProposals' => $connection,
            'importedProposalsArray' => [],
            'badLines' => [],
            'lineErrors' => [],
            'duplicates' => [],
            'mandatoryMissing' => [],
            'errorCode' => 'BAD_DATA_MODEL',
        ];

        $this->__invoke($input, $viewer)->shouldReturn($fail);
    }

    public function it_return_an_error_step_not_found(
        Arg $input,
        MediaRepository $mediaRepository,
        Media $media,
        ImportProposalsFromCsv $importProposalsFromCsv,
        ProposalForm $proposalForm,
        ProposalFormRepository $proposalFormRepository,
        CollectStep $step,
        User $viewer
    ) {
        $this->getMockedGraphQLArgumentFormatted(argument: $input);

        $viewer->isOnlyProjectAdmin()->willReturn(false);

        $input->offsetGet(offset: 'csvToImport')->willReturn('MediaUUID');
        $media->getProviderReference()->willReturn('filename.csv');
        $mediaRepository->find(id: 'MediaUUID')->willReturn($media);
        $importProposalsFromCsv
            ->setFilePath(filePath: '/public/media/default/0001/01/filename.csv')
            ->shouldBeCalled()
        ;

        $input->offsetGet(offset: 'delimiter')->willReturn(';');
        $input->offsetGet(offset: 'dryRun')->willReturn(false);
        $importProposalsFromCsv->setDelimiter(delimiter: ';')->shouldBeCalled();

        $input->offsetGet(offset: 'proposalFormId')->willReturn('badUUID');
        $proposalFormRepository->find(id: 'badUUID')->willReturn($proposalForm);

        $importProposalsFromCsv->setProposalForm(proposalForm: $proposalForm)->shouldBeCalled();
        $proposalForm->getStep()->willReturn($step);
        $importProposalsFromCsv
            ->import(dryRun: false, skipDuplicateLines: true, isCli: false)
            ->willThrow(new \RuntimeException(message: 'STEP_NOT_FOUND'))
        ;

        $this->shouldThrow(new \RuntimeException(message: 'STEP_NOT_FOUND'))->during(method: '__invoke', arguments: [
            $input,
            $viewer,
        ]);
    }
}
