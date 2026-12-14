<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\LogicJump;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Form\Type\PurifiedTextType;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

abstract class AbstractQuestionType extends AbstractType
{
    /**
     * @// TODO: delete `private` and `required` during the refacto.
     *
     * @see https://github.com/cap-collectif/platform/issues/6073 tech task.
     */
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder->add(child: 'id', type: IntegerType::class);
        $builder->add(child: 'temporaryId', type: TextType::class);
        $builder->add(child: 'title', type: PurifiedTextType::class, options: [
            'strip_tags' => true,
            'purify_html' => true,
            'purify_html_profile' => 'admin',
            'trim' => true,
        ]);
        $builder->add(child: 'helpText', type: PurifiedTextType::class, options: [
            'strip_tags' => true,
            'purify_html' => true,
            'purify_html_profile' => 'admin',
        ]);
        $builder->add(child: 'description', type: TextType::class, options: [
            'purify_html' => true,
            'purify_html_profile' => 'admin',
        ]);
        $builder->add(child: 'descriptionUsingJoditWysiwyg');
        $builder->add(child: 'alwaysJumpDestinationQuestion', type: RelayNodeType::class, options: [
            'required' => false,
            'class' => AbstractQuestion::class,
        ]);

        $builder->add(child: 'jumps', type: CollectionType::class, options: [
            'allow_add' => true,
            'allow_delete' => true,
            'by_reference' => false,
            'entry_type' => LogicJumpType::class,
            'delete_empty' => static fn (?LogicJump $jump = null) => null === $jump
                || (null === $jump->getOrigin() && null === $jump->getDestination()),
        ]);
        $builder->add(child: 'private', type: CheckboxType::class);
        $builder->add(child: 'required', type: CheckboxType::class);
        $builder->add(child: 'hidden', type: CheckboxType::class);
        $builder->add(child: 'type', type: IntegerType::class);
    }
}
