<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostAuthor;
use Capco\AppBundle\Entity\PostTranslation;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Form\ProposalPostType;
use Capco\AppBundle\GraphQL\Error\BaseProposalError;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Post\PostUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;

class AddProposalNewsMutation implements MutationInterface
{
    use MutationTrait;

    final public const PROPOSAL_DOESNT_ALLOW_NEWS = 'PROPOSAL_DOESNT_ALLOW_NEWS';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly LoggerInterface $logger,
        private readonly LocaleRepository $localeRepository,
        private readonly Publisher $publisher,
        private readonly PostUrlResolver $urlResolver
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        try {
            /** @var Proposal $proposal */
            $proposal = $this->getProposal(input: $input, viewer: $viewer);
            $this->checkProjectAllowProposalNews(proposal: $proposal);
            $proposalPost = $this->createProposalPost(input: $input, proposal: $proposal, viewer: $viewer);

            /** @var ProposalFormNotificationConfiguration $config */
            $config = $proposal->getProposalForm()->getNotificationsConfiguration();

            if ($config->isOnProposalNewsCreate()) {
                $this->publisher->publish(
                    messageType: 'proposal_news.create',
                    message: new Message(body: json_encode(value: ['proposalNewsId' => $proposalPost->getId()]))
                );
            }

            return [
                'proposalPost' => $proposalPost,
                'proposal' => $proposal,
                'errorCode' => null,
                'postURL' => $this->urlResolver->__invoke(post: $proposalPost),
            ];
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }
    }

    private function getProposal(Arg $input, User $viewer): Proposal
    {
        $proposalGlobalId = $input->offsetGet(offset: 'proposalId');
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalGlobalId, userOrAnon: $viewer);
        if (!$proposal || !$proposal instanceof Proposal) {
            $this->logger->error(message: 'Unknown proposal with id: ' . $proposalGlobalId);

            throw new UserError(message: BaseProposalError::PROPOSAL_NOT_FOUND);
        }
        if ($proposal->getAuthor() !== $viewer && !$viewer->isAdmin()) {
            throw new UserError(message: BaseProposalError::ACCESS_DENIED);
        }

        return $proposal;
    }

    private function checkProjectAllowProposalNews(Proposal $proposal): void
    {
        if (!$proposal->isProposalAuthorAllowedToAddNews()) {
            throw new UserError(message: self::PROPOSAL_DOESNT_ALLOW_NEWS);
        }
    }

    private function createProposalPost(Arg $input, Proposal $proposal, User $viewer): Post
    {
        $proposalPost = new Post();
        $postAuthor = PostAuthor::create(post: $proposalPost, author: $viewer);
        $proposalPost->addProposal(proposal: $proposal);
        $proposalPost->addAuthor(postAuthor: $postAuthor);
        $proposalPost->setDisplayedOnBlog(displayedOnBlog: false);
        $proposalPost->publishNow();

        $values = $input->getArrayCopy();
        unset($values['proposalId']);
        $form = $this->formFactory->create(type: ProposalPostType::class, data: $proposalPost);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            throw new UserError(message: UpdateProposalNewsMutation::INVALID_DATA);
        }

        LocaleUtils::indexTranslations(values: $values);

        foreach ($this->localeRepository->findEnabledLocalesCodes() as $availableLocale) {
            if (isset($values['translations'][$availableLocale])) {
                $translation = new PostTranslation();
                $translation->setTranslatable(translatable: $proposalPost);
                $translation->setLocale(locale: $availableLocale);
                if (isset($values['translations'][$availableLocale]['title'])) {
                    $translation->setTitle(title: $values['translations'][$availableLocale]['title']);
                }
                if (isset($values['translations'][$availableLocale]['body'])) {
                    $translation->setBody(
                        body: htmlentities(
                            string: (string) $values['translations'][$availableLocale]['body'],
                            flags: \ENT_QUOTES,
                            encoding: 'UTF-8'
                        )
                    );
                }
                if (isset($values['translations'][$availableLocale]['abstract'])) {
                    $translation->setAbstract(
                        abstract: $values['translations'][$availableLocale]['abstract']
                    );
                }
                $proposalPost->addTranslation(translation: $translation);
            }
        }
        $this->em->persist($proposalPost);
        $this->em->flush();

        return $proposalPost;
    }
}
