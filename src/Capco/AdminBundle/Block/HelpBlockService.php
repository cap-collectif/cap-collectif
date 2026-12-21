<?php

namespace Capco\AdminBundle\Block;

use Sonata\BlockBundle\Block\BlockContextInterface;
use Sonata\BlockBundle\Block\Service\AbstractBlockService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\OptionsResolver\OptionsResolver;

class HelpBlockService extends AbstractBlockService
{
    /**
     * @return string
     */
    public function getName()
    {
        return 'Besoin d\'aide ?';
    }

    public function execute(
        BlockContextInterface $blockContext,
        ?Response $response = null
    ): Response {
        return $this->renderResponse(
            view: $blockContext->getTemplate(),
            parameters: ['settings' => $blockContext->getSettings(), 'block' => $blockContext->getBlock()],
            response: $response
        );
    }

    public function configureSettings(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(defaults: [
            'title' => 'Besoin d\'aide ?',
            'template' => '@CapcoAdmin/Block/help.html.twig',
        ]);
    }
}
