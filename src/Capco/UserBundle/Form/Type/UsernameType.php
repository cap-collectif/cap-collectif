<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Form\Type\PurifiedTextType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;

class UsernameType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder->add(child: 'username', type: PurifiedTextType::class, options: [
            'strip_tags' => true,
            'required' => true,
            'purify_html' => true,
            'purify_html_profile' => 'admin',
        ]);
    }
}
