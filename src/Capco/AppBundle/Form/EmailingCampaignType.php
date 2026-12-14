<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\MailingList;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Form\Type\PurifiedTextType;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Capco\AppBundle\Mailer\Enum\EmailingCampaignInternalList;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class EmailingCampaignType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'name', type: PurifiedTextType::class, options: [
                'required' => true,
                'purify_html' => true,
                'strip_tags' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'senderEmail', type: EmailType::class, options: [
                'required' => true,
            ])
            ->add(child: 'senderName', type: PurifiedTextType::class, options: [
                'required' => true,
                'purify_html' => true,
                'strip_tags' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'mailingList', type: EntityType::class, options: [
                'class' => MailingList::class,
                'required' => false,
            ])
            ->add(child: 'emailingGroup', type: EntityType::class, options: [
                'class' => Group::class,
                'required' => false,
            ])
            ->add(child: 'mailingInternal', type: ChoiceType::class, options: [
                'choices' => EmailingCampaignInternalList::ALL,
                'required' => false,
            ])
            ->add(child: 'emailingGroup', type: RelayNodeType::class, options: [
                'class' => Group::class,
                'required' => false,
            ])
            ->add(child: 'project', type: RelayNodeType::class, options: [
                'class' => Project::class,
                'required' => false,
            ])
            ->add(child: 'object', type: PurifiedTextType::class, options: [
                'required' => false,
                'purify_html' => true,
                'strip_tags' => true,
                'purify_html_profile' => 'admin',
                'empty_data' => '',
            ])
            ->add(child: 'content', type: TextType::class, options: [
                'required' => false,
                'empty_data' => '',
            ])
            ->add(child: 'unlayerConf', type: TextType::class, options: [
                'required' => false,
                'empty_data' => '',
            ])
            ->add(child: 'sendAt', type: DateTimeType::class, options: [
                'required' => false,
                'widget' => 'single_text',
            ])
        ;
    }
}
