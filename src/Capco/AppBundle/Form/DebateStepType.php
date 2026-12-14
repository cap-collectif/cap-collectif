<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Debate\DebateArticle;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Form\Step\AbstractStepFormType;
use Capco\AppBundle\Form\Type\OrderedCollectionType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Valid;

class DebateStepType extends AbstractStepFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);

        $builder
            ->add(child: 'body', type: TextType::class)
            ->add(child: 'metaDescription', type: TextType::class, options: [
                'required' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'customCode', type: TextareaType::class, options: [
                'required' => true,
            ])
            ->add(child: 'isEnabled', type: CheckboxType::class)
            ->add(child: 'timeless', type: CheckboxType::class)
            ->add(child: 'debateType', type: TextType::class)
            ->add(child: 'debateContent', type: TextType::class)
            ->add(child: 'isAnonymousParticipationAllowed', type: CheckboxType::class)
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
            'data_class' => DebateStep::class,
            'csrf_protection' => false,
            'translation_domain' => 'CapcoAppBundle',
            'constraints' => new Valid(),
        ]);
    }
}
