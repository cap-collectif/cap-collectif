<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventTranslation;
use Capco\AppBundle\Form\EventType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Mutation\Event\AbstractEventMutation;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\GlobalDistrictRepository;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\ThemeRepository;
use Capco\AppBundle\Resolver\SettableOwnerResolver;
use Capco\AppBundle\Utils\Map;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Error\UserError;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class AddEventsMutation extends AbstractEventMutation
{
    use MutationTrait;

    public function __construct(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        Indexer $indexer,
        Publisher $publisher,
        AuthorizationCheckerInterface $authorizationChecker,
        TranslatorInterface $translator,
        private readonly LocaleRepository $localeRepository,
        private readonly UserRepository $userRepo,
        private readonly ThemeRepository $themeRepo,
        private readonly ProjectRepository $projectRepository,
        private readonly SettableOwnerResolver $settableOwnerResolver,
        private readonly Map $map,
        private readonly GlobalDistrictRepository $globalDistrictRepository
    ) {
        parent::__construct(
            em: $em,
            globalIdResolver: $globalIdResolver,
            formFactory: $formFactory,
            indexer: $indexer,
            publisher: $publisher,
            authorizationChecker: $authorizationChecker,
            translator: $translator
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $importedEvents = [];
        $notFoundEmails = [];
        $notFoundThemes = [];
        $notFoundDistricts = [];
        $notFoundProjects = [];
        $brokenDates = [];

        foreach ($input->offsetGet(offset: 'events') as $eventInput) {
            foreach ($eventInput as &$ev) {
                $ev = '' === $ev ? null : $ev;
            }
            unset($ev);
            $this->defaultTranslation(values: $eventInput);

            $this->handleAddress(eventInput: $eventInput);

            /** @var User $user */
            $author = $this->userRepo->findOneByEmail(email: $eventInput['authorEmail'] ?? '');

            $eventInput['startAt'] = $eventInput['startAt']
                ? $this->parseStringDate(stringDate: $eventInput['startAt'])
                : null;
            $eventInput['endAt'] = $eventInput['endAt']
                ? $this->parseStringDate(stringDate: $eventInput['endAt'])
                : null;

            if (null === $eventInput['startAt']) {
                $brokenDates[] = null;
            }

            if ($author) {
                unset($eventInput['authorEmail']);

                if (\is_array(value: $eventInput['themes']) && !empty($eventInput['themes'])) {
                    $themeIds = [];
                    foreach ($eventInput['themes'] as $key => $themeTitle) {
                        $theme = $this->themeRepo->findOneWithTitle(term: $themeTitle);
                        if (!$theme) {
                            $notFoundThemes[] = $themeTitle;
                            unset($eventInput['themes'][$key]);

                            continue;
                        }
                        $themeIds[] = $theme->getId();
                    }
                    $eventInput['themes'] = $themeIds;
                }

                if (\is_array(value: $eventInput['districts']) && !empty($eventInput['districts'])) {
                    $districtIds = [];
                    foreach ($eventInput['districts'] as $key => $districtTitle) {
                        $district = $this->globalDistrictRepository->findOneByTitle(title: $districtTitle);
                        if (!$district) {
                            $notFoundDistricts[] = $districtTitle;
                            unset($eventInput['districts'][$key]);

                            continue;
                        }
                        $districtIds[] = $district->getId();
                    }
                    $eventInput['districts'] = $districtIds;
                }

                if ($this->validateDates(startAt: $eventInput['startAt'], endAt: $eventInput['endAt'])) {
                    $event = (new Event())
                        ->setAuthor(author: $author)
                        ->setOwner(
                            owner: $this->settableOwnerResolver->__invoke(
                                ownerId: $input->offsetGet(offset: 'owner'),
                                viewer: $viewer
                            )
                        )
                        ->setCreator(creator: $viewer)
                    ;

                    if (\is_array(value: $eventInput['projects']) && !empty($eventInput['projects'])) {
                        foreach ($eventInput['projects'] as $key => $projectTitle) {
                            $project = $this->projectRepository->findOneBy(criteria: [
                                'title' => $projectTitle,
                            ]);
                            if (!$project) {
                                $notFoundProjects[] = $projectTitle;
                                unset($eventInput['projects'][$key]);

                                continue;
                            }
                            $event->addProject(project: $project);
                        }
                    }
                    unset($eventInput['projects']);

                    $this->setSteps(event: $event, viewer: $viewer, values: $eventInput);
                    unset($eventInput['steps']);

                    LocaleUtils::indexTranslations(values: $eventInput);

                    $form = $this->formFactory->create(type: EventType::class, data: $event);
                    $form->submit(submittedData: $eventInput, clearMissing: false);
                    if ($form->isSubmitted() && !$form->isValid()) {
                        throw GraphQLException::fromFormErrors(form: $form);
                    }

                    foreach (
                        $this->localeRepository->findEnabledLocalesCodes() as $availableLocale
                    ) {
                        if (isset($eventInput['translations'][$availableLocale])) {
                            $translation = new EventTranslation();
                            $translation->setTranslatable(translatable: $event);
                            $translation->setLocale(locale: $availableLocale);
                            if (isset($eventInput['translations'][$availableLocale]['title'])) {
                                $translation->setTitle(
                                    title: $eventInput['translations'][$availableLocale]['title']
                                );
                            }
                            if (isset($eventInput['translations'][$availableLocale]['body'])) {
                                $translation->setBody(
                                    body: $eventInput['translations'][$availableLocale]['body']
                                );
                            }
                            if (isset($eventInput['translations'][$availableLocale]['metaDescription'])) {
                                $translation->setMetaDescription(
                                    metaDescription: $eventInput['translations'][$availableLocale]['metaDescription']
                                );
                            }
                            if (isset($eventInput['translations'][$availableLocale]['link'])) {
                                $translation->setLink(
                                    link: $eventInput['translations'][$availableLocale]['link']
                                );
                            }
                            $event->addTranslation(translation: $translation);
                        }
                    }
                    $this->em->persist($event);

                    $importedEvents[] = $event;
                } else {
                    $brokenDates[] = $this->checkIsAValidDate(dateString: $eventInput['startAt'])
                        ? $eventInput['endAt']
                        : $eventInput['startAt'];
                }
            } else {
                $notFoundEmails[] = $eventInput['authorEmail'];
            }
        }

        if (false === $input->offsetGet(offset: 'dryRun')) {
            $this->em->flush();
        }

        return [
            'importedEvents' => $importedEvents,
            'userErrors' => [],
            'notFoundEmails' => array_unique(array: $notFoundEmails),
            'notFoundThemes' => array_unique(array: $notFoundThemes),
            'notFoundProjects' => array_unique(array: $notFoundProjects),
            'brokenDates' => array_unique(array: $brokenDates),
            'notFoundDistricts' => array_unique(array: $notFoundDistricts),
        ];
    }

    public function validateDates(string $startAt, ?string $endAt): bool
    {
        if ($endAt) {
            return $this->checkIsAValidDate(dateString: $startAt) && $this->checkIsAValidDate(dateString: $endAt);
        }

        return $this->checkIsAValidDate(dateString: $startAt);
    }

    private function checkIsAValidDate($dateString): bool
    {
        return (bool) strtotime(datetime: (string) $dateString);
    }

    /**
     * allow retro-compatibility for imports.
     *
     * @param array<string, mixed> $values
     */
    private function defaultTranslation(array &$values): array
    {
        if (empty($values['translations'])) {
            if ($values['title'] && $values['body']) {
                $values['translations'][] = [
                    'title' => $values['title'],
                    'body' => $values['body'],
                    'metaDescription' => $values['metaDescription'],
                    'link' => $values['link'],
                    'locale' => $this->localeRepository->getDefaultCode(),
                ];
                unset(
                    $values['title'],
                    $values['body'],
                    $values['metaDescription'],
                    $values['link']
                );
            } else {
                throw new UserError(message: 'must provide title and body');
            }
        }

        return $values;
    }

    private function parseStringDate(string $stringDate): string
    {
        $stringDate = str_replace(search: '/', replace: '-', subject: $stringDate);

        return (new \DateTime(datetime: $stringDate))->format(format: 'Y-m-d H:i:s');
    }

    private function handleAddress(array &$eventInput): void
    {
        $address = $eventInput['address'] ?? '';
        $zipCode = $eventInput['zipCode'] ?? '';
        $city = $eventInput['city'] ?? '';
        $country = $eventInput['country'] ?? '';

        if (!$address) {
            $addressJson = $this->map->getFormattedAddress(address: "{$zipCode} {$city} {$country}");
            if (!$addressJson) {
                return;
            }
            $addressJsonArray = json_decode(json: (string) $addressJson, associative: true);
            if (!$addressJsonArray) {
                return;
            }
            $eventInput['address'] = $addressJsonArray[0]['formatted_address'];
            $eventInput['addressJson'] = $addressJson;

            return;
        }
        $addressJson = $this->map->getFormattedAddress(address: "{$address} {$zipCode} {$city} {$country}");
        $eventInput['addressJson'] = $addressJson;
    }
}
