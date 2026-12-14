<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Form\Type\PurifiedTextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MediaQuestionType extends AbstractQuestionType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);
        $builder->add(child: 'description', type: PurifiedTextType::class, options: [
            'purify_html' => true,
            'purify_html_profile' => 'admin',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: ['data_class' => MediaQuestion::class, 'csrf_protection' => false]);
    }
}
