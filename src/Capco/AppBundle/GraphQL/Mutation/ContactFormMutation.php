<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\ContactForm\ContactForm;
use Capco\AppBundle\Entity\ContactForm\ContactFormTranslation;
use Capco\AppBundle\Form\ContactFormType;
use Capco\AppBundle\Form\ContactType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Notifier\ContactNotifier;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class ContactFormMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em,
        private readonly ContactNotifier $contactNotifier,
        private readonly FormFactoryInterface $formFactory,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly LocaleRepository $localeRepository
    ) {}

    /**
     * @return array<string, ContactForm>
     */
    public function send(Argument $input, ?User $viewer): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        $id = $arguments['idContactForm'];

        /** @var ContactForm $contactForm */
        $contactForm = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);

        if (!$contactForm) {
            throw new UserError(message: sprintf('Unknown contact form with id "%s"', $id));
        }
        unset($arguments['idContactForm']);

        $form = $this->formFactory->create(type: ContactType::class);
        $form->submit(submittedData: $arguments, clearMissing: false);
        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . (string) $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->contactNotifier->onContact(
            recipientEmail: $contactForm->getEmail(),
            senderEmail: $arguments['email'],
            senderName: $arguments['name'],
            message: $arguments['body'],
            object: $arguments['title'],
            title: $contactForm->getTitle()
        );
        $this->em->flush();

        return [
            'contactForm' => $contactForm,
        ];
    }

    /**
     * @return array<string, ContactForm>
     */
    public function add(Argument $input): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();

        /** @var ContactForm $contactForm */
        $contactForm = new ContactForm();
        LocaleUtils::indexTranslations(values: $arguments);

        $form = $this->formFactory->create(type: ContactFormType::class, data: $contactForm);
        $form->submit(submittedData: $arguments, clearMissing: false);
        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . (string) $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }
        foreach ($this->localeRepository->findEnabledLocalesCodes() as $availableLocale) {
            if (isset($arguments['translations'][$availableLocale])) {
                $translation = new ContactFormTranslation();
                $translation->setTranslatable(translatable: $contactForm);
                $translation->setLocale(locale: $availableLocale);
                if (isset($arguments['translations'][$availableLocale]['title'])) {
                    $translation->setTitle(title: $arguments['translations'][$availableLocale]['title']);
                }
                if (isset($arguments['translations'][$availableLocale]['body'])) {
                    $translation->setBody(body: $arguments['translations'][$availableLocale]['body']);
                }
                if (isset($arguments['translations'][$availableLocale]['confidentiality'])) {
                    $translation->setConfidentiality(
                        confidentiality: $arguments['translations'][$availableLocale]['confidentiality']
                    );
                }
            }
        }

        $this->em->persist($contactForm);
        $this->em->flush();

        return [
            'contactForm' => $contactForm,
        ];
    }

    /**
     * @return array<string, ContactForm>
     */
    public function update(Argument $input, ?User $viewer): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        $id = $arguments['id'];

        /** @var ContactForm $contactForm */
        $contactForm = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);

        unset($arguments['id']);

        if (!$contactForm) {
            throw new UserError(message: 'Contact Form not found.');
        }

        $form = $this->formFactory->create(type: ContactFormType::class, data: $contactForm);

        LocaleUtils::indexTranslations(values: $arguments);

        $form->submit(submittedData: $arguments, clearMissing: false);
        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . (string) $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        try {
            $this->em->flush();
        } catch (DriverException $e) {
            throw new UserError(message: $e->getMessage());
        }

        return [
            'contactForm' => $contactForm,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function remove(Argument $input, ?User $viewer): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        $id = $arguments['id'];

        /** @var ContactForm $contactForm */
        $contactForm = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);

        if (!$contactForm) {
            throw new UserError(message: 'Contact Form not found.');
        }

        try {
            foreach ($contactForm->getTranslations() as $translation) {
                $this->em->remove($translation);
            }
            $this->em->remove($contactForm);
            $this->em->flush();
        } catch (DriverException $e) {
            throw new UserError(message: $e->getMessage());
        }

        return [
            'deletedContactFormId' => $arguments['id'],
        ];
    }
}
