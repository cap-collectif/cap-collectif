<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Valid;

class DebateOpinionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'title', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'body', type: TextareaType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'bodyUsingJoditWysiwyg')
            ->add(child: 'author', type: RelayNodeType::class, options: [
                'class' => User::class,
            ])
            ->add(child: 'type', type: TextType::class, options: [])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => DebateOpinion::class,
            'csrf_protection' => false,
            'constraints' => new Valid(),
        ]);
    }
}
