<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\ContactForm\ContactForm;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;

class ContactFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'translations', type: TranslationCollectionType::class, options: [
                'fields' => ['id', 'title', 'body', 'confidentiality', 'locale'],
            ])
            ->add(child: 'interlocutor', type: TextType::class, options: [
                'label' => 'contact.form.interlocutor',
                'required' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
                'constraints' => [new NotBlank(options: ['message' => 'contact.no_interlocutor'])],
            ])
            ->add(child: 'title', type: TextType::class, options: [
                'label' => 'contact.form.title',
                'required' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
                'constraints' => [new NotBlank(options: ['message' => 'contact.title'])],
            ])
            ->add(child: 'email', type: EmailType::class, options: [
                'label' => 'global.email',
                'required' => true,
                'help' => 'global.email.format',
                'help_attr' => [
                    'id' => 'email-help',
                ],
                'attr' => [
                    'aria-describedby' => 'email-error email-help',
                ],
                'constraints' => [
                    new NotBlank(options: ['message' => 'contact.no_email']),
                    new Email(options: [
                        'message' => 'global.constraints.email.invalid',
                        'payload' => ['id' => 'email-error'],
                    ]),
                ],
            ])
            ->add(child: 'body', type: TextType::class, options: [
                'label' => 'contact.form.body',
                'required' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
                'attr' => [
                    'rows' => '10',
                    'cols' => '30',
                ],
                'constraints' => [new NotBlank(options: ['message' => 'contact.no_body'])],
            ])
            ->add(child: 'bodyUsingJoditWysiwyg')
            ->add(child: 'confidentiality', type: TextType::class, options: [
                'required' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
                'attr' => [
                    'rows' => '10',
                    'cols' => '30',
                ],
                'constraints' => [new NotBlank(options: ['message' => 'contact.no_body'])],
            ])
            ->add(child: 'confidentialityUsingJoditWysiwyg')
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => ContactForm::class,
            'translation_domain' => 'CapcoAppBundle',
            'csrf_protection' => false,
        ]);
    }
}
