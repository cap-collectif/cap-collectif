<?php

namespace Capco\AdminBundle\Block;

use Capco\AdminBundle\Resolver\RecentContributionsResolver;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\BlockBundle\Block\BlockContextInterface;
use Sonata\BlockBundle\Block\Service\AbstractBlockService;
use Sonata\BlockBundle\Model\BlockInterface;
use Sonata\Form\Validator\ErrorElement;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Twig\Environment;

class RecentContributionsBlockService extends AbstractBlockService
{
    public function __construct(
        Environment $templating,
        protected RecentContributionsResolver $resolver
    ) {
        parent::__construct(twig: $templating);
    }

    public function buildEditForm(FormMapper $formMapper, BlockInterface $block)
    {
        $formMapper->add(name: 'settings', type: 'sonata_type_immutable_array', options: [
            'keys' => [
                ['number', 'integer', ['required' => true]],
                ['title', 'text', ['required' => false]],
            ],
        ]);
    }

    public function execute(
        BlockContextInterface $blockContext,
        ?Response $response = null
    ): Response {
        $contributions = $this->resolver->getRecentContributions(limit: 10);

        $parameters = [
            'context' => $blockContext,
            'settings' => $blockContext->getSettings(),
            'block' => $blockContext->getBlock(),
            'contributions' => $contributions,
        ];

        return $this->renderPrivateResponse(view: $blockContext->getTemplate(), parameters: $parameters, response: $response);
    }

    /**
     * @return string
     */
    public function getName()
    {
        return 'recent_contributions';
    }

    public function configureSettings(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(defaults: [
            'number' => 10,
            'title' => 'Recents contributions',
            'template' => '@CapcoAdmin/Block/recent_contributions.html.twig',
        ]);
    }

    public function validateBlock(ErrorElement $errorElement, BlockInterface $block) {}
}
