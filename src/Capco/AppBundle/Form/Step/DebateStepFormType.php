<?php

namespace Capco\AppBundle\Form\Step;

use Capco\AppBundle\Entity\Debate\DebateArticle;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Enum\DebateType;
use Capco\AppBundle\Form\DebateArticleType;
use Capco\AppBundle\Form\Type\OrderedCollectionType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DebateStepFormType extends AbstractStepFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);
        $builder->add(child: 'articles', type: OrderedCollectionType::class, options: [
            'entry_type' => DebateArticleType::class,
            'on_update' => static function (
                DebateArticle $itemFromDb,
                DebateArticle $itemFromUser
            ) {
                $itemFromDb->setUrl(url: $itemFromUser->getUrl());
            },
        ]);
        $builder->add(child: 'debateType', type: ChoiceType::class, options: [
            'choices' => [
                DebateType::WYSIWYG => DebateType::WYSIWYG,
                DebateType::FACE_TO_FACE => DebateType::FACE_TO_FACE,
            ],
        ]);
        $builder->add(child: 'debateContent', type: TextType::class, options: [
            'purify_html' => true,
            'purify_html_profile' => 'admin',
        ]);
        $builder->add(child: 'debateContentUsingJoditWysiwyg');
        $builder
            ->add(child: 'isAnonymousParticipationAllowed')
            ->add(child: 'articles', type: OrderedCollectionType::class, options: [
                'entry_type' => DebateArticleType::class,
                'on_update' => static function (
                    DebateArticle $itemFromDb,
                    DebateArticle $itemFromUser
                ) {
                    $itemFromDb->setUrl(url: $itemFromUser->getUrl());
                },
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => DebateStep::class,
        ]);
    }
}
