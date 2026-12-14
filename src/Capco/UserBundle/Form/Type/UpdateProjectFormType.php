<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\AppBundle\Entity\ProjectType;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\StepDisplayType;
use Capco\AppBundle\Form\Type\PurifiedTextType;
use Capco\AppBundle\Validator\Constraints\CheckExternalLink;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class UpdateProjectFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'title', type: PurifiedTextType::class, options: [
                'required' => true,
                'purify_html' => true,
                'strip_tags' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'authors', type: EntityType::class, options: [
                'class' => ProjectAuthor::class,
                'multiple' => true,
                'choice_label' => 'id',
            ])
            ->add(child: 'projectType', type: EntityType::class, options: [
                'required' => false,
                'class' => ProjectType::class,
            ])
            ->add(child: 'isExternal')
            ->add(child: 'externalLink', type: UrlType::class, options: [
                'constraints' => [new CheckExternalLink(), new NotBlank()],
            ])
            ->add(child: 'externalParticipantsCount', type: NumberType::class, options: [])
            ->add(child: 'externalContributionsCount', type: NumberType::class, options: [])
            ->add(child: 'externalVotesCount', type: NumberType::class, options: [])
            ->add(child: 'publishedAt', type: DateTimeType::class, options: [
                'required' => true,
                'widget' => 'single_text',
            ])
            ->add(child: 'themes', type: EntityType::class, options: [
                'class' => Theme::class,
                'multiple' => true,
                'choice_label' => 'id',
            ])
            ->add(child: 'cover', type: EntityType::class, options: [
                'required' => false,
                'class' => Media::class,
            ])
            ->add(child: 'stepDisplayType', type: ChoiceType::class, options: [
                'choices' => StepDisplayType::getAvailableTypes(),
                'preferred_choices' => StepDisplayType::NUMBERED_LIST,
                'empty_data' => StepDisplayType::NUMBERED_LIST,
                'required' => false,
            ])
            ->add(child: 'video', type: TextType::class, options: [
                'required' => false,
            ])
            ->add(child: 'locale', type: EntityType::class, options: [
                'required' => false,
                'class' => Locale::class,
            ])
            ->add(child: 'address', type: PurifiedTextType::class, options: [
                'required' => false,
                'strip_tags' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: ['data_class' => Project::class, 'csrf_protection' => false]);
    }
}
