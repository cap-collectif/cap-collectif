<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Entity\Section\SectionCarrouselElement;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<SectionCarrouselElement>
 */
class SectionCarrouselElementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(child: 'id')
            ->add(child: 'type')
            ->add(child: 'title')
            ->add(child: 'description')
            ->add(child: 'buttonLabel')
            ->add(child: 'isDisplayed')
            ->add(child: 'position')
            ->add(child: 'redirectLink')
            ->add(child: 'image', type: RelayNodeType::class, options: ['class' => Media::class])
            ->add(child: 'section', type: RelayNodeType::class, options: ['class' => Section::class])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(defaults: [
            'data_class' => SectionCarrouselElement::class,
        ]);
    }
}
