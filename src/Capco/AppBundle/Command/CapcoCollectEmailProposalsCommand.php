<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\CollectStepImapServerConfig;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Imap\Exception\FolderNotFoundException;
use Capco\AppBundle\Imap\ImapClient;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Gaufrette\Filesystem as GaufretteFilesystem;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webklex\PHPIMAP\Message;
use Webklex\PHPIMAP\Support\AttachmentCollection;

#[AsCommand(
    name: 'capco:collect-email-proposals',
    description: 'Read email inboxes to create proposals',
)]
class CapcoCollectEmailProposalsCommand extends Command
{
    public const ZIP_FILES_THRESHOLD = 5;
    public const MAX_MEDIA_SIZE_BYTES = 8000000; // 8Mo

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em,
        private readonly Indexer $indexer,
        private readonly MediaProvider $mediaProvider,
        private readonly CollectStepRepository $collectStepRepository,
        private readonly TranslatorInterface $translator,
        private readonly TokenGenerator $tokenGenerator,
        private readonly Manager $manager,
        private readonly GaufretteFilesystem $gaufretteFilesystem,
        private readonly LoggerInterface $logger,
        private ?SymfonyStyle $io = null,
        ?string $name = null
    ) {
        parent::__construct(name: $name);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io = new SymfonyStyle(input: $input, output: $output);

        if (!$this->manager->isActive(name: Manager::collect_proposals_by_email)) {
            $this->io->warning(message: 'Feature toggle ' . Manager::collect_proposals_by_email . ' not enabled');

            return Command::INVALID;
        }

        $steps = $this->collectStepRepository->findByEnabledImapConfig();

        $this->io->info(message: 'Fetching inboxes from ' . \count(value: $steps) . ' steps');

        foreach ($steps as $step) {
            $config = $step->getCollectStepImapServerConfig();

            try {
                $this->createProposalFromMailBox(config: $config);
            } catch (\Exception $e) {
                $this->io->error(message: $e->getMessage());

                continue;
            }
        }

        $this->io->info(message: 'Command ran successfully');

        return Command::SUCCESS;
    }

    private function createProposalFromMailBox(CollectStepImapServerConfig $config): void
    {
        $serverUrl = $config->getServerUrl();
        $login = $config->getEmail();
        $password = $config->getPassword();
        $folderPath = $config->getFolder();

        $imapClient = new ImapClient(serverUrl: $serverUrl, login: $login, password: $password);
        $client = $imapClient->getClient();
        $client->connect();

        $folder = $client->getFolderByPath(folder_path: $folderPath);

        if (!$folder) {
            throw new FolderNotFoundException(message: 'Folder not found: ' . $folderPath);
        }

        $step = $config->getCollectStep();
        $proposalForm = $step->getProposalForm();

        $messages = $folder->messages()->unseen()->get();

        $messagesCount = \count(value: $messages);

        $this->io->info(message: "Parsing {$messagesCount} messages");

        $stepIsTimeless = $step->isTimeless();
        $stepEndAt = $step->getEndAt();
        $stepStartAt = $step->getStartAt();

        /** @var Message $message */
        foreach ($messages as $message) {
            try {
                $sentAt = new \DateTime(datetime: $message->getDate()->get()->__toString());
                $isSentAfterStepIsClosed = !$stepIsTimeless && $sentAt > $stepEndAt;
                if ($isSentAfterStepIsClosed) {
                    $this->io->error(message: 'Step is closed');
                    $message->setFlag(flag: 'Seen');

                    continue;
                }

                $isSentBeforeStepIsOpened = !$stepIsTimeless && $sentAt < $stepStartAt;

                if ($isSentBeforeStepIsOpened) {
                    $this->io->error(message: 'Step is not opened yet.');
                    $message->setFlag(flag: 'Seen');

                    continue;
                }

                $body = $this->parseBody(body: $message->getHTMLBody());

                if (!$body) {
                    $this->io->error(message: 'Cannot create proposal because body is empty');
                    $message->setFlag(flag: 'Seen');

                    continue;
                }

                $attachments = $message->getAttachments()->filter(callback: fn ($attachment) => \strlen(string: (string) $attachment->getContent()) <= self::MAX_MEDIA_SIZE_BYTES);
                $hasMediaQuestion = \count(value: $proposalForm->getRealQuestions()->filter(p: fn ($question) => $question instanceof MediaQuestion)) > 0;

                $medias = new ArrayCollection();
                if ($hasMediaQuestion && $attachments->isNotEmpty()) {
                    if (\count(value: $attachments) >= self::ZIP_FILES_THRESHOLD) {
                        $medias = $this->saveAndZipMedias(attachments: $attachments);
                    } else {
                        $medias = $this->saveMedias(attachments: $attachments);
                    }
                }

                $title = $this->decodeString(string: $message->getSubject()->get());
                $senderEmail = $message->getFrom()->get()->toArray()['mail'];
                $user = $this->getUser(email: $senderEmail);

                $this->createProposal(user: $user, title: $title, body: $body, proposalForm: $proposalForm, medias: $medias);

                $this->em->flush();
                $this->indexer->finishBulk();

                $message->setFlag(flag: 'Seen');
            } catch (\Exception $e) {
                $message->unsetFlag(flag: 'Seen');

                $this->em->clear();

                $this->logger->error(message: 'Failed to process email proposal, marking as unread for retry', context: [
                    'subject' => $message->getSubject()->get(),
                    'from' => $message->getFrom()->get()->toArray()['mail'] ?? 'unknown',
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                $this->io->error(message: "Failed to process email: {$e->getMessage()}. Email marked as unread for retry.");

                continue;
            }
        }
    }

    private function parseBody(string $body): string
    {
        $body = $this->decodeString(string: $body);

        return preg_replace(pattern: '/<meta[^>]*>/', replacement: '', subject: $body);
    }

    // in remote server it is encoded in ASCII, so we need to convert it
    private function decodeString(string $string): string
    {
        $encoding = mb_detect_encoding(string: $string);
        if ('UTF-8' !== $encoding) {
            return iconv_mime_decode(string: $string, mode: 0, encoding: 'UTF-8') ?: '';
        }

        return $string;
    }

    private function sanitizeFilename(string $filename): string
    {
        $filename = $this->decodeString(string: $filename);

        $filename = basename(path: $filename);

        $filename = preg_replace(pattern: '/[^a-zA-Z0-9._-]/', replacement: '_', subject: $filename);

        $filename = preg_replace(pattern: '/_+/', replacement: '_', subject: (string) $filename);

        $filename = trim(string: (string) $filename, characters: '_');

        if (\strlen(string: $filename) > 200) {
            $ext = pathinfo(path: $filename, flags: \PATHINFO_EXTENSION);
            $name = pathinfo(path: $filename, flags: \PATHINFO_FILENAME);
            $maxNameLength = 195 - \strlen(string: $ext);
            $filename = substr(string: $name, offset: 0, length: $maxNameLength) . '.' . $ext;
        }

        if (empty($filename) || '.' === $filename) {
            $filename = 'attachment_' . uniqid();
        }

        return $filename;
    }

    private function saveAndZipMedias(AttachmentCollection $attachments): ArrayCollection
    {
        $medias = new ArrayCollection();
        $tempZipFilename = "{$this->tokenGenerator->generateToken()}.zip";
        $tempZipPath = sys_get_temp_dir() . '/' . $tempZipFilename;

        $zip = new \ZipArchive();
        if (!$zip->open(filename: $tempZipPath, flags: \ZipArchive::CREATE)) {
            throw new \Exception(message: 'Failed opening zip archive');
        }

        foreach ($attachments as $attachment) {
            $originalFilename = $attachment->filename;
            $sanitizedFilename = $this->sanitizeFilename(filename: $originalFilename);
            $content = $attachment->getContent();

            if (!empty($content)) {
                $zip->addFromString(name: $sanitizedFilename, content: $content);
            }
        }

        $zip->close();

        try {
            $file = new File(path: $tempZipPath);
            $media = new Media();
            $media->setProviderName(providerName: MediaProvider::class);
            $media->setBinaryContent(binaryContent: $file);
            $media->setName(name: $tempZipFilename);
            $media->setContentType(contentType: $file->getMimeType() ?: 'application/zip');
            $media->setSize(size: $file->getSize());
            $media->setContext(context: 'default');
            $media->setEnabled(enabled: true);

            $providerReference = $this->mediaProvider->generateName(media: $media);
            $media->setProviderReference(providerReference: $providerReference);

            $zipContent = file_get_contents(filename: $tempZipPath);
            $gaufrettePath = "default/0001/01/{$providerReference}";
            $bytesWritten = $this->gaufretteFilesystem->write(key: $gaufrettePath, content: $zipContent, overwrite: true);

            $this->em->persist($media);
            $medias->add(element: $media);

            $this->logger->info(message: 'Zip archive saved', context: [
                'provider_reference' => $providerReference,
                'bytes' => $bytesWritten,
                'attachments' => \count(value: $attachments),
            ]);

            $this->io->info(message: 'Created zip archive with ' . \count(value: $attachments) . " attachments: {$providerReference} ({$bytesWritten} bytes)");
        } catch (\Exception $e) {
            $this->logger->error(message: 'Failed to save zip archive', context: [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        } finally {
            if (file_exists(filename: $tempZipPath)) {
                unlink(filename: $tempZipPath);
            }
        }

        return $medias;
    }

    private function saveMedias(AttachmentCollection $attachments): ArrayCollection
    {
        $medias = new ArrayCollection();

        foreach ($attachments as $attachment) {
            $tempPath = null;

            try {
                $originalFilename = $attachment->filename;
                $sanitizedFilename = $this->sanitizeFilename(filename: $originalFilename);
                $content = $attachment->getContent();

                if (empty($content)) {
                    $this->logger->warning(message: 'Attachment content is empty', context: [
                        'filename' => $originalFilename,
                    ]);

                    continue;
                }

                $extension = pathinfo(path: $sanitizedFilename, flags: \PATHINFO_EXTENSION) ?: 'bin';
                $tempPath = sys_get_temp_dir() . '/' . uniqid(prefix: 'email_attachment_') . '.' . $extension;
                file_put_contents(filename: $tempPath, data: $content);

                $file = new File(path: $tempPath);
                $media = new Media();
                $media->setProviderName(providerName: MediaProvider::class);
                $media->setBinaryContent(binaryContent: $file);
                $media->setName(name: $sanitizedFilename);
                $media->setContentType(contentType: $file->getMimeType());
                $media->setSize(size: $file->getSize());
                $media->setContext(context: 'default');
                $media->setEnabled(enabled: true);

                $providerReference = $this->mediaProvider->generateName(media: $media);
                $media->setProviderReference(providerReference: $providerReference);

                $gaufrettePath = "default/0001/01/{$providerReference}";
                $bytesWritten = $this->gaufretteFilesystem->write(key: $gaufrettePath, content: $content, overwrite: true);

                $this->em->persist($media);
                $medias->add(element: $media);

                $this->logger->info(message: 'Attachment saved', context: [
                    'original' => $originalFilename,
                    'provider_reference' => $providerReference,
                    'bytes' => $bytesWritten,
                ]);

                $this->io->info(message: "Saved attachment: {$originalFilename} as {$providerReference} ({$bytesWritten} bytes)");
            } catch (\Exception $e) {
                $this->logger->error(message: 'Failed to save email attachment', context: [
                    'filename' => $attachment->filename ?? 'unknown',
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                $this->io->warning(message: "Failed to save attachment: {$attachment->filename} - {$e->getMessage()}");
            } finally {
                if ($tempPath && file_exists(filename: $tempPath)) {
                    unlink(filename: $tempPath);
                }
            }
        }

        return $medias;
    }

    private function getUser(string $email): User
    {
        $user = $this->userRepository->findOneBy(criteria: ['email' => $email]);

        if ($user) {
            return $user;
        }

        $user = (new User())
            ->setEmail(email: $email)
            ->setConfirmationToken(confirmationToken: null)
            ->setEnabled(enabled: true)
            ->setUsername(username: $this->translator->trans(id: 'contribution-by-email'))
        ;

        $this->em->persist($user);

        $this->io->info(message: 'User created with email ' . $email);

        return $user;
    }

    private function createProposal(User $user, ?string $title, string $body, ProposalForm $proposalForm, ArrayCollection $medias): void
    {
        $proposal = (new Proposal())
            ->setAuthor(author: $user)
            ->setTitle(title: $title)
            ->setBody(body: $body)
            ->setProposalForm(proposalForm: $proposalForm)
            ->setDraft(draft: true)
            ->setConsentInternalCommunicationToken(consentInternalCommunicationToken: $this->tokenGenerator->generateToken())
        ;

        // handle attachments
        $questions = $proposalForm->getRealQuestions();

        /** * @var AbstractQuestion $question */
        foreach ($questions as $question) {
            if ($question instanceof MediaQuestion && !$medias->isEmpty()) {
                $mediaResponse = (new MediaResponse())
                    ->setProposal(proposal: $proposal)
                    ->setQuestion(question: $question)
                    ->setMedias($medias)
                ;

                $this->em->persist($mediaResponse);

                break;
            }
        }

        $this->em->persist($proposal);

        if (!$title) {
            $proposal->setTitle(title: $this->translator->trans(id: 'proposal-email-ref-number', parameters: ['ref' => $proposal->getFullReference()]));
        }

        $this->indexer->buildDocumentAndAddToBulk(object: $proposal);
        $this->indexer->buildDocumentAndAddToBulk(object: $proposal->getAuthor());

        $this->io->info(message: 'Proposal created with title ' . $title);
    }
}
