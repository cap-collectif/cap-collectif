<?php

declare(strict_types=1);

// Prepare a real SQL/Elasticsearch ballot and capture its confirmation email for Cypress.
use App\Kernel;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ActionButtonLabel;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Enum\VoteType;
use Capco\AppBundle\Message\ProposalVoteConfirmationMessage;
use Capco\AppBundle\MessageHandler\ProposalVoteConfirmationMessageHandler;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\Tests\Command\EmailCaptureListener;
use Capco\Tests\Mailer\EmailCaptureTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
if (file_exists(dirname(__DIR__, 2) . '/.env.local')) {
    (new Dotenv())->load(dirname(__DIR__, 2) . '/.env.local');
}
$_SERVER['SYMFONY_ENV'] = $_ENV['SYMFONY_ENV'] = 'test';

require dirname(__DIR__, 2) . '/config/bootstrap.php';
$kernel = new Kernel('test', (bool) $_SERVER['APP_DEBUG']);
$kernel->boot();
$container = $kernel->getContainer()->get('test.service_container');
assert($container instanceof ContainerInterface);
$router = $container->get('router');
$router->getContext()->setHost('capco.test')->setScheme('https');
$em = $container->get('doctrine')->getManager();
$selection = ($argv[1] ?? 'collect') === 'selection';
$proposal = $em->find(Proposal::class, $selection ? 'proposal2' : 'proposalSmsVote3');
$step = $selection ? $em->find(SelectionStep::class, 'selectionstep1') : $proposal->getStep();
$step->setIsEnabled(true);
$step->setStartAt(new DateTime('-1 day'));
$step->setEndAt(new DateTime('+1 month'));
$step->setVoteType(VoteType::SIMPLE);
$step->setVotesMin(null);
$step->setVotesLimit(null);
$step->setVotesRanking(false);
$step->setBudget(null);
$step->setVoteThreshold(null);
$step->setSecretBallot(false);
$step->setActionButtonLabel(ActionButtonLabel::SIGN);
$step->setSendVoteConfirmationEmail(true);
$step->getRequirements()->clear();
$step->getProject()->setVisibility(ProjectVisibilityMode::VISIBILITY_PUBLIC);
$participant = (new Participant())
    ->setEmail('vote-link-' . bin2hex(random_bytes(8)) . '@example.com')
    ->setUsername('Email voter')
    ->setToken(bin2hex(random_bytes(32)))
    ->setConsentInternalCommunication(true)
;
$vote = $selection ? (new ProposalSelectionVote())->setSelectionStep($step) : (new ProposalCollectVote())->setCollectStep($step);
$vote->setProposal($proposal)->setParticipant($participant)->setPrivate(true)->setIsAccounted(true);
$vote->setCompletedStatus();
$em->persist($participant);
$em->persist($vote);
$em->flush();
$indexer = $container->get(Indexer::class);
$indexer->index($vote::class, $vote->getId());
$indexer->index(Proposal::class, $proposal->getId());
$indexer->finishBulk();

$captureFactory = new class($container) {
    use EmailCaptureTrait;

    private static ContainerInterface $container;

    public function __construct(ContainerInterface $container)
    {
        self::$container = $container;
    }

    public static function getContainer(): ContainerInterface
    {
        return self::$container;
    }

    public function capture(): EmailCaptureListener
    {
        return $this->captureEmails();
    }
};
$capture = $captureFactory->capture();
$container->get(ProposalVoteConfirmationMessageHandler::class)(new ProposalVoteConfirmationMessage((int) $vote->getId()));
if (1 !== count($capture->messages)) {
    throw new RuntimeException('Expected exactly one vote confirmation email.');
}
$body = $capture->messages[0]->getHtmlBody();
assert(is_string($body));
$html = new Crawler($body);
echo json_encode([
    'url' => $html->filter('a[href*="/proposal-vote/cancel?"]')->attr('href'),
    'stepUrl' => $container->get(UrlResolver::class)->getStepUrl($step),
    'proposalId' => base64_encode('Proposal:' . $proposal->getId()),
    'title' => $proposal->getTitle(),
    'stepId' => base64_encode('AbstractStep:' . $step->getId()),
], JSON_THROW_ON_ERROR) . PHP_EOL;
$kernel->shutdown();
