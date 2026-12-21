<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\District\AbstractDistrict;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Capco\AppBundle\Toggle\Manager;
use Infinite\FormBundle\Form\Type\PolyCollectionType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Valid;

/**
 * @extends AbstractType<Proposal>
 */
class ProposalType extends AbstractType
{
    public function __construct(
        protected Manager $toggleManager
    ) {}

    /**
     * @param FormBuilderInterface<null|Proposal> $builder
     * @param array<string, mixed>                $options
     *
     * @throws \Exception
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isDraft = $builder->getData()->isDraft();

        /** @var ?ProposalForm $form */
        $form = $options['proposalForm'];
        if (!$form) {
            throw new \Exception(message: 'A proposal form is needed to create or update a proposal.');
        }

        $builder
            ->add(child: 'title', type: TextType::class, options: [
                'required' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'summary', type: TextareaType::class, options: [
                'required' => false,
                'purify_html' => true,
                'purify_html_profile' => 'user',
            ])
            ->add(child: 'body', type: TextareaType::class, options: [
                'required' => $isDraft,
                'purify_html' => true,
                'purify_html_profile' => 'user',
            ])
            ->add(child: 'bodyUsingJoditWysiwyg')
            ->add(child: 'participant', type: RelayNodeType::class, options: [
                'class' => Participant::class,
            ])
        ;

        if ($this->toggleManager->isActive(name: Manager::themes) && $form->isUsingThemes()) {
            $builder->add(child: 'theme');
        }

        if ($form->isUsingCategories()) {
            $builder->add(child: 'category');
        }

        if ($this->toggleManager->isActive(name: Manager::districts) && $form->isUsingDistrict()) {
            $builder->add(child: 'district', type: RelayNodeType::class, options: [
                'class' => AbstractDistrict::class,
            ]);
        }

        if ($form->getUsingAddress()) {
            $builder->add(child: 'address', type: TextType::class);
        }

        $builder->add(child: 'responses', type: PolyCollectionType::class, options: [
            'allow_add' => true,
            'allow_delete' => true,
            'by_reference' => false,
            'index_property' => 'position',
            'types' => [ValueResponseType::class, MediaResponseType::class],
            'type_name' => AbstractResponse::TYPE_FIELD_NAME,
        ]);

        $builder->add(child: 'media');
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(defaults: [
            'data_class' => Proposal::class,
            'csrf_protection' => false,
            'translation_domain' => false,
            'constraints' => new Valid(),
            'proposalForm' => null,
        ]);
    }
}
