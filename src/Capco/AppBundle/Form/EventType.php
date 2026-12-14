<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Form\Persister\EventDistrictsPersister;
use Capco\AppBundle\Form\Subscriber\EventDistrictsFieldSubscriber;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EventType extends AbstractType
{
    public function __construct(
        private readonly EventDistrictsPersister $eventDistrictsPersister
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'translations', type: TranslationCollectionType::class, options: [
                'fields' => ['id', 'title', 'body', 'metaDescription', 'link', 'locale'],
            ])
            ->add(child: 'title', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'body', type: TextareaType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'bodyUsingJoditWysiwyg')
            ->add(child: 'startAt', type: DateTimeType::class, options: [
                'widget' => 'single_text',
            ])
            ->add(child: 'endAt', type: DateTimeType::class, options: [
                'widget' => 'single_text',
            ])
            ->add(child: 'enabled', type: CheckboxType::class)
            ->add(child: 'guestListEnabled', type: CheckboxType::class)
            ->add(child: 'link', type: UrlType::class)
            ->add(child: 'media', type: EntityType::class, options: [
                'class' => Media::class,
            ])
            ->add(child: 'metaDescription', type: TextType::class)
            ->add(child: 'commentable')
            ->add(child: 'link')
            ->add(child: 'addressJson', type: TextType::class)
            ->add(child: 'address', type: TextType::class)
            ->add(child: 'city', type: TextType::class)
            ->add(child: 'zipCode', type: TextType::class)
            ->add(child: 'country', type: TextType::class)
            ->add(child: 'customCode', type: TextType::class)
            ->add(child: 'themes', type: RelayNodeType::class, options: [
                'multiple' => true,
                'class' => Theme::class,
            ])
            ->add(child: 'review', type: EventReviewType::class)
            ->add(child: 'authorAgreeToUsePersonalDataForEventOnly', type: CheckboxType::class)
            ->add(child: 'adminAuthorizeDataTransfer', type: CheckboxType::class)
            ->add(child: 'measurable', type: CheckboxType::class)
            ->add(child: 'maxRegistrations', type: NumberType::class)
            ->add(child: 'districts', type: EntityType::class, options: [
                'class' => GlobalDistrict::class,
                'multiple' => true,
                'required' => true,
                'mapped' => false,
            ])
        ;

        $builder->addEventSubscriber(subscriber: new EventDistrictsFieldSubscriber(persister: $this->eventDistrictsPersister));
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => Event::class,
        ]);
    }
}
