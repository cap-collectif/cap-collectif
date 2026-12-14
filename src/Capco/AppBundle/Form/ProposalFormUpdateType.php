<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Validator\Constraints\CheckMapCenter;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Valid;

class ProposalFormUpdateType extends AbstractType
{
    public function __construct(
        protected Manager $toggleManager
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'title', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'titleHelpText', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])

            ->add(child: 'description', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'descriptionUsingJoditWysiwyg')
            ->add(child: 'usingDescription', type: CheckboxType::class)
            ->add(child: 'descriptionMandatory', type: CheckboxType::class)
            ->add(child: 'descriptionHelpText', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])

            ->add(child: 'usingSummary', type: CheckboxType::class)
            ->add(child: 'summaryHelpText', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])

            ->add(child: 'usingIllustration', type: CheckboxType::class)
            ->add(child: 'illustrationHelpText', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])

            ->add(child: 'proposalInAZoneRequired', type: CheckboxType::class)

            ->add(child: 'usingThemes', type: CheckboxType::class)
            ->add(child: 'themeMandatory', type: CheckboxType::class)
            ->add(child: 'themeHelpText', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])

            ->add(child: 'usingDistrict', type: CheckboxType::class)
            ->add(child: 'districtMandatory', type: CheckboxType::class)
            ->add(child: 'districtHelpText', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])

            ->add(child: 'usingCategories', type: CheckboxType::class)
            ->add(child: 'categoryMandatory', type: CheckboxType::class)
            ->add(child: 'categoryHelpText', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])

            ->add(child: 'usingAddress', type: CheckboxType::class)
            ->add(child: 'addressHelpText', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'mapCenter', type: TextType::class, options: [
                'constraints' => [new CheckMapCenter()],
            ])
            ->add(child: 'zoomMap', type: IntegerType::class)

            ->add(child: 'commentable', type: CheckboxType::class)
            ->add(child: 'costable', type: CheckboxType::class)
            ->add(child: 'suggestingSimilarProposals', type: CheckboxType::class)

            ->add(child: 'categories', type: CollectionType::class, options: [
                'entry_type' => ProposalCategoryType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'delete_empty' => fn (?ProposalCategory $category = null) => null === $category || 'NULL' === $category->getName(),
            ])

            ->add(child: 'questions', type: CollectionType::class, options: [
                'allow_add' => true,
                'allow_delete' => true,
                'entry_type' => QuestionnaireAbstractQuestionType::class,
                'by_reference' => false,
                'delete_empty' => fn (?QuestionnaireAbstractQuestion $questionnaireAbstractQuestion = null) => null === $questionnaireAbstractQuestion
                    || null === $questionnaireAbstractQuestion->getQuestion()
                    || empty($questionnaireAbstractQuestion->getQuestion()->getTitle()),
            ])

            ->add(child: 'allowAknowledge', type: CheckboxType::class)
            ->add(child: 'objectType', type: TextType::class)
            ->add(child: 'canContact', type: CheckboxType::class)
            ->add(child: 'isGridViewEnabled', type: CheckboxType::class)
            ->add(child: 'isListViewEnabled', type: CheckboxType::class)
            ->add(child: 'isMapViewEnabled', type: CheckboxType::class)
        ;

        $builder
            ->add(child: 'usingWebPage', type: CheckboxType::class)
            ->add(child: 'usingFacebook', type: CheckboxType::class)
            ->add(child: 'usingTwitter', type: CheckboxType::class)
            ->add(child: 'usingLinkedIn', type: CheckboxType::class)
            ->add(child: 'usingInstagram', type: CheckboxType::class)
            ->add(child: 'usingYoutube', type: CheckboxType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => ProposalForm::class,
            'constraints' => new Valid(),
        ]);
    }
}
