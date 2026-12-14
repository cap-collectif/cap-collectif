<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class CommentExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'capco_comment_can_show', callable: [
                CommentRuntime::class,
                'canShowCommentOnObject',
            ]),
            new TwigFunction(name: 'capco_comment_proposal_count', callable: [
                CommentRuntime::class,
                'getProposalCommentsCount',
            ]),
            new TwigFunction(name: 'capco_comment_can_add', callable: [
                CommentRuntime::class,
                'canAddCommentOnObject',
            ]),
            new TwigFunction(name: 'capco_comment_object_url', callable: [
                CommentRuntime::class,
                'getRelatedObjectUrl',
            ]),
            new TwigFunction(name: 'capco_comment_object', callable: [CommentRuntime::class, 'getRelatedObject']),
            new TwigFunction(name: 'capco_comment_object_admin_url', callable: [
                CommentRuntime::class,
                'getRelatedObjectAdminUrl',
            ]),
        ];
    }
}
