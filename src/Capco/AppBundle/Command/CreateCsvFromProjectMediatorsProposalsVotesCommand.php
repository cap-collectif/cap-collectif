<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\ExportHeaders;
use Capco\AppBundle\EventListener\GraphQlAclListener;
use Capco\AppBundle\GraphQL\ConnectionTraversor;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\ContributorNameResolver;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\SelectionStepRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Capco\AppBundle\Utils\Map;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Overblog\GraphQLBundle\Request\Executor;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

class CreateCsvFromProjectMediatorsProposalsVotesCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    private readonly string $projectRootDir;

    public function __construct(
        GraphQlAclListener $listener,
        private readonly ConnectionTraversor $connectionTraversor,
        ExportUtils $exportUtils,
        private readonly Executor $executor,
        private readonly Manager $toggleManager,
        string $projectRootDir,
        private readonly SelectionStepRepository $selectionStepRepository,
        private readonly ProjectRepository $projectRepository,
        private readonly ProposalRepository $proposalRepository,
        private readonly LoggerInterface $logger,
        private readonly ProposalUrlResolver $proposalUrlResolver,
        private readonly RequestStack $requestStack,
        private readonly TranslatorInterface $translator,
        private readonly ContributorNameResolver $contributorNameResolver,
        private readonly Map $map
    ) {
        $listener->disableAcl();
        $this->projectRootDir = $projectRootDir;
        parent::__construct(exportUtils: $exportUtils);
    }

    public static function getFilename(string $slug): string
    {
        return self::getShortenedFilename(filename: 'mediators_proposals_votes_' . $slug);
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this->setName(name: 'capco:export:projects-mediators-proposals-votes')->setDescription(
            description: 'Create csv file from projects mediators proposals votes data'
        );

        $this->addArgument(
            name: 'projectId',
            mode: InputArgument::REQUIRED,
            description: 'Please provide the project id where you want to export mediators proposals votes.'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $delimiter = $input->getOption(name: 'delimiter');

        if (!$this->toggleManager->isActive(name: 'export')) {
            $output->writeln(messages: 'Please enable "export" feature to run this command');

            return 1;
        }

        $projectId = $input->getArgument(name: 'projectId');

        /** @var Project $project */
        $project = $this->projectRepository->find(id: ['id' => $projectId]);
        $projectMediatorsProposalsVotes = $this->selectionStepRepository->findProjectMediatorsProposalsVotes(projectId: $projectId);

        $fileName = self::getFilename(slug: $project->getSlug());
        $writer = WriterFactory::create(writerType: Type::CSV, delimiter: $delimiter);
        $writer->openToFile(
            outputFilePath: sprintf('%s/public/export/%s', $this->projectRootDir, $fileName)
        );

        ['keys' => $headerKeys, 'translations' => $headerTranslations] = $this->getHeaders();
        $writer->addRow(row: WriterEntityFactory::createRowFromArray(cellValues: $headerTranslations));
        $progressBar = new ProgressBar(output: $output, max: \count(value: $projectMediatorsProposalsVotes));

        foreach ($projectMediatorsProposalsVotes as $projectMediatorsProposalsVote) {
            $proposal = $this->proposalRepository->find(id: $projectMediatorsProposalsVote['proposal_id']);

            $projectMediatorsProposalsVote['proposal_url'] = $this->proposalUrlResolver->__invoke(proposal: $proposal);

            $orderedArray = array_flip(array: $headerKeys);
            $orderedArray['proposal_id'] = GlobalId::toGlobalId(type: 'Proposal', id: $projectMediatorsProposalsVote['proposal_id']);
            $orderedArray['proposal_title'] = $projectMediatorsProposalsVote['title'];
            $orderedArray['proposal_reference'] = $this->quoteProposalReference(value: $projectMediatorsProposalsVote['reference']);
            $orderedArray['proposal_url'] = $projectMediatorsProposalsVote['proposal_url'];
            $orderedArray['vote_id'] = $projectMediatorsProposalsVote['vote_id'];
            $orderedArray['vote_date'] = $projectMediatorsProposalsVote['created_at'];
            $orderedArray['vote_ranking'] = $projectMediatorsProposalsVote['position'];
            $orderedArray['vote_validation'] = 1 == $projectMediatorsProposalsVote['is_accounted'] ? $this->translator->trans(id: 'global.yes') : $this->translator->trans(id: 'global.no');
            $orderedArray['voter_id'] = $projectMediatorsProposalsVote['participant_id'];
            $orderedArray['voter_lastname'] = $projectMediatorsProposalsVote['lastname'];
            $orderedArray['voter_firstname'] = $projectMediatorsProposalsVote['firstname'];
            $orderedArray['voter_usage_firstname'] = $projectMediatorsProposalsVote['usage_firstname'];
            $orderedArray['voter_usage_lastname'] = $projectMediatorsProposalsVote['usage_lastname'];
            $orderedArray['voter_date_of_birth'] = $projectMediatorsProposalsVote['date_of_birth'];
            $orderedArray['voter_address'] = $this->map->getReadableAddress(jsonStringAddress: $projectMediatorsProposalsVote['postal_address']);
            $orderedArray['voter_email'] = $projectMediatorsProposalsVote['email'];
            $orderedArray['voter_phone'] = $projectMediatorsProposalsVote['phone'];
            $orderedArray['mediator_id'] = $projectMediatorsProposalsVote['mediator_id'];
            $orderedArray['mediator_username'] = $projectMediatorsProposalsVote['mediator_is_anonymized']
                ? $this->contributorNameResolver->anonymizedName()
                : $projectMediatorsProposalsVote['username'];

            $writer->addRow(row: WriterEntityFactory::createRowFromArray(cellValues: $orderedArray));
        }

        $this->executeSnapshot(input: $input, output: $output, id: $fileName);

        $writer->close();
        $output->writeln(messages: 'The export file "' . $fileName . '" has been created.');
        $progressBar->finish();

        $output->writeln(messages: 'All projects mediators proposals votes have been successfully exported!');

        return 0;
    }

    private function quoteProposalReference(mixed $value): mixed
    {
        return null === $value || '' === $value ? $value : '"' . $value . '"';
    }

    /**
     * @return array{keys: non-empty-list<string>, translations: non-empty-list<string>}
     */
    private function getHeaders(): array
    {
        $headers = [
            'proposal_id' => $this->translator->trans(id: 'export_proposal_id'),
            'proposal_reference' => $this->translator->trans(id: 'export_proposal_reference'),
            'proposal_title' => $this->translator->trans(id: 'export_proposal_title'),
            'proposal_url' => $this->translator->trans(id: 'export_proposal_url'),
            'vote_id' => $this->translator->trans(id: 'export_vote_id'),
            'vote_date' => $this->translator->trans(id: 'export_vote_date'),
            'vote_ranking' => $this->translator->trans(id: 'export_vote_ranking'),
            'vote_validation' => $this->translator->trans(id: 'export_vote_validation'),
            'voter_id' => $this->translator->trans(id: 'export_voter_id'),
            'voter_lastname' => $this->translator->trans(id: 'export_voter_lastname'),
            'voter_firstname' => $this->translator->trans(id: 'export_voter_firstname'),
            'voter_usage_firstname' => $this->translator->trans(id: ExportHeaders::EXPORT_PARTICIPANT_USAGE_FIRSTNAME),
            'voter_usage_lastname' => $this->translator->trans(id: ExportHeaders::EXPORT_PARTICIPANT_USAGE_LASTNAME),
            'voter_date_of_birth' => $this->translator->trans(id: 'export_voter_date_of_birth'),
            'voter_address' => $this->translator->trans(id: 'export_voter_address'),
            'voter_email' => $this->translator->trans(id: 'export_voter_email'),
            'voter_phone' => $this->translator->trans(id: 'export_voter_phone'),
            'mediator_id' => $this->translator->trans(id: 'export_mediator_id'),
            'mediator_username' => $this->translator->trans(id: 'export_mediator_username'),
        ];

        return [
            'keys' => array_keys(array: $headers),
            'translations' => array_values(array: $headers),
        ];
    }
}
