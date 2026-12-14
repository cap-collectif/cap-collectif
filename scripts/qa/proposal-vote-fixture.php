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

$root = __DIR__ . '/../..';

require $root . '/vendor/autoload.php';
if (file_exists(filename: $root . '/.env.local')) {
    (new Dotenv())->load(path: $root . '/.env.local');
}
$_SERVER['SYMFONY_ENV'] = $_ENV['SYMFONY_ENV'] = 'test';

require $root . '/config/bootstrap.php';
$kernel = new Kernel(environment: 'test', debug: (bool) $_SERVER['APP_DEBUG']);
$kernel->boot();
$container = $kernel->getContainer()->get(id: 'test.service_container');
assert(assertion: $container instanceof ContainerInterface);
$router = $container->get(id: 'router');
$router->getContext()->setHost('capco.test')->setScheme('https');
$em = $container->get(id: 'doctrine')->getManager();
$selection = ($argv[1] ?? 'collect') === 'selection';
$proposal = $em->find(Proposal::class, $selection ? 'proposal2' : 'proposalSmsVote3');
$step = $selection ? $em->find(SelectionStep::class, 'selectionstep1') : $proposal->getStep();
$step->setIsEnabled(true);
$step->setStartAt(new DateTime(datetime: '-1 day'));
$step->setEndAt(new DateTime(datetime: '+1 month'));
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
    ->setEmail(email: 'vote-link-' . bin2hex(string: random_bytes(length: 8)) . '@example.com')
    ->setUsername(username: 'Email voter')
    ->setToken(token: bin2hex(string: random_bytes(length: 32)))
    ->setConsentInternalCommunication(consentInternalCommunication: true)
;
$vote = $selection ? (new ProposalSelectionVote())->setSelectionStep(selectionStep: $step) : (new ProposalCollectVote())->setCollectStep(collectStep: $step);
$vote->setProposal(proposal: $proposal)->setParticipant(participant: $participant)->setPrivate(true)->setIsAccounted(true);
$vote->setCompletedStatus();
$em->persist($participant);
$em->persist($vote);
$em->flush();
$indexer = $container->get(id: Indexer::class);
$indexer->index($vote::class, $vote->getId());
$indexer->index(Proposal::class, $proposal->getId());
$indexer->finishBulk();

$captureFactory = new class(container: $container) {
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
$container->get(id: ProposalVoteConfirmationMessageHandler::class)(new ProposalVoteConfirmationMessage(voteId: (int) $vote->getId()));
if (1 !== count(value: $capture->messages)) {
    throw new RuntimeException(message: 'Expected exactly one vote confirmation email.');
}
$body = $capture->messages[0]->getHtmlBody();
assert(assertion: is_string(value: $body));
$html = new Crawler(node: $body);
echo json_encode(value: [
    'url' => $html->filter(selector: 'a[href*="/proposal-vote/cancel?"]')->attr(attribute: 'href'),
    'stepUrl' => $container->get(id: UrlResolver::class)->getStepUrl($step),
    'proposalId' => base64_encode(string: 'Proposal:' . $proposal->getId()),
    'title' => $proposal->getTitle(),
    'stepId' => base64_encode(string: 'AbstractStep:' . $step->getId()),
], flags: JSON_THROW_ON_ERROR) . PHP_EOL;
$kernel->shutdown();
