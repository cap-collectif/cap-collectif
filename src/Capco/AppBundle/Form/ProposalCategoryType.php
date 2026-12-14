<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\CategoryImage;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Validator\Constraints\ValidProposalCategoryColor;
use Capco\AppBundle\Validator\Constraints\ValidProposalCategoryIcon;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProposalCategoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'id')
            ->add(child: 'name', type: TextType::class)
            ->add(child: 'icon', type: null, options: [
                'constraints' => [new ValidProposalCategoryIcon()],
            ])
            ->add(child: 'color', type: null, options: [
                'constraints' => [new ValidProposalCategoryColor()],
            ])
            ->add(child: 'categoryImage', type: EntityType::class, options: ['class' => CategoryImage::class])
            ->add(child: 'newCategoryImage', type: EntityType::class, options: [
                'class' => Media::class,
                'mapped' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => ProposalCategory::class,
        ]);
    }
}
