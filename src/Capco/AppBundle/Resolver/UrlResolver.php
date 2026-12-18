<?php

namespace Capco\AppBundle\Resolver;

use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\GraphQL\Resolver\Step\StepUrlResolver;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;

class UrlResolver
{
    protected string $defaultLocale;

    public function __construct(
        protected RouterInterface $router,
        protected Manager $manager,
        protected RequestStack $requestStack,
        LocaleResolver $localeResolver,
        protected StepUrlResolver $stepUrlResolver
    ) {
        $this->defaultLocale = $localeResolver->getDefaultLocaleCodeForRequest();
    }

    public function generateOpinionOrProposalRoute($object, bool $absolute): string
    {
        $locale = $this->defaultLocale;
        $request = $this->requestStack->getCurrentRequest();
        if ($request) {
            $locale = $request->getLocale();
        }

        if (!$object) {
            return '';
        }

        $referenceType = $absolute ? RouterInterface::ABSOLUTE_URL : RouterInterface::RELATIVE_PATH;
        if ($object instanceof Opinion && $object->getProject() && $object->getOpinionType()) {
            return $this->router->generate(
                name: 'app_project_show_opinion',
                parameters: [
                    'projectSlug' => $object->getProject()->getSlug(),
                    'stepSlug' => $object->getStep()->getSlug(),
                    'opinionTypeSlug' => $object->getOpinionType()->getSlug(),
                    'opinionSlug' => $object->getSlug(),
                    '_locale' => $locale,
                ],
                referenceType: $referenceType
            );
        }

        if ($object instanceof OpinionVersion) {
            /** @var Opinion $opinion */
            $opinion = $object->getParent();
            if ($opinion->getProject() && $opinion->getOpinionType()) {
                return $this->router->generate(
                    name: 'app_project_show_opinion_version',
                    parameters: [
                        'projectSlug' => $opinion->getProject()->getSlug(),
                        'stepSlug' => $opinion->getStep()->getSlug(),
                        'opinionTypeSlug' => $opinion->getOpinionType()->getSlug(),
                        'opinionSlug' => $opinion->getSlug(),
                        'versionSlug' => $object->getSlug(),
                        '_locale' => $locale,
                    ],
                    referenceType: $referenceType
                );
            }
        }

        if ($object instanceof Proposal && $object->getProject()) {
            return $object->getProject()
                ? $this->router->generate(
                    name: 'app_project_show_proposal',
                    parameters: [
                        'projectSlug' => $object->getProject()->getSlug(),
                        'stepSlug' => $object->getStep()->getSlug(),
                        'proposalSlug' => $object->getSlug(),
                        '_locale' => $locale,
                    ],
                    referenceType: $referenceType
                )
                : $this->router->generate(name: 'app_homepage', parameters: ['_locale' => $locale]);
        }

        return '';
    }

    public function getStepUrl(?AbstractStep $step = null, bool $absolute = false): string
    {
        return $this->stepUrlResolver->__invoke(step: $step);
    }

    public function getHomeUrl(bool $absolute = false): string
    {
        $locale = $this->defaultLocale;
        $request = $this->requestStack->getCurrentRequest();
        if ($request) {
            $locale = $request->getLocale();
        }

        return $this->router->generate(
            name: 'app_homepage',
            parameters: ['_locale' => $locale],
            referenceType: $absolute ? RouterInterface::ABSOLUTE_URL : RouterInterface::RELATIVE_PATH
        );
    }

    public function getObjectUrl($object, bool $absolute = false): string
    {
        $locale = $this->defaultLocale;
        $request = $this->requestStack->getCurrentRequest();
        if ($request) {
            $locale = $request->getLocale();
        }

        $referenceType = $absolute ? RouterInterface::ABSOLUTE_URL : RouterInterface::RELATIVE_PATH;
        if ($object instanceof Post && $object->getSlug()) {
            return $this->router->generate(
                name: 'app_blog_show',
                parameters: ['slug' => $object->getSlug(), '_locale' => $locale],
                referenceType: $referenceType
            );
        }

        if ($object instanceof DebateArgument && $object->getProject() && $object->getStep()) {
            return $this->router->generate(
                name: 'app_project_show_debate',
                parameters: [
                    'projectSlug' => $object->getProject()->getSlug(),
                    'stepSlug' => $object->getStep()->getSlug(),
                    '_locale' => $locale,
                ],
                referenceType: $referenceType
            );
        }

        if ($object instanceof Argument && $object->getParent() && $object->getId()) {
            return $this->generateOpinionOrProposalRoute(object: $object->getParent(), absolute: $absolute)
                . '#arg-'
                . $object->getId();
        }

        if ($object instanceof Source && $object->getParent() && $object->getId()) {
            return $this->generateOpinionOrProposalRoute(object: $object->getParent(), absolute: $absolute)
                . '#source-'
                . $object->getId();
        }

        if ($object instanceof AbstractStep) {
            return $this->getStepUrl(step: $object, absolute: $absolute);
        }

        if ($object instanceof Event) {
            $translations = $object->getTranslations();
            $translation = $translations->get(key: $locale);
            if (!$translation?->getSlug()) {
                $translation = $translations->get(key: $this->defaultLocale);
            }
            if (!$translation?->getSlug()) {
                foreach ($translations as $candidate) {
                    if ($candidate->getSlug()) {
                        $translation = $candidate;

                        break;
                    }
                }
            }

            return $translation?->getSlug()
                ? $this->router->generate(
                    name: 'app_event_show',
                    parameters: ['slug' => $translation->getSlug(), '_locale' => $translation->getLocale()],
                    referenceType: $referenceType
                )
                : '';
        }

        if ($object instanceof Comment && $object->getRelatedObject()) {
            return $this->getObjectUrl(object: $object->getRelatedObject(), absolute: $absolute)
                . '#comment_'
                . $object->getId();
        }

        if ($object instanceof Reporting && $object->getRelated()) {
            return $this->getObjectUrl(object: $object->getRelated(), absolute: $absolute);
        }

        if ($object instanceof Theme && $object->getSlug()) {
            return $this->router->generate(
                name: 'app_theme_show',
                parameters: ['slug' => $object->getSlug(), '_locale' => $locale],
                referenceType: $referenceType
            );
        }

        if ($object instanceof User && $object->getSlug()) {
            return $this->manager->isActive(name: 'profiles')
                ? $this->router->generate(
                    name: 'capco_user_profile_show_all',
                    parameters: ['slug' => $object->getSlug(), '_locale' => $locale],
                    referenceType: $referenceType
                )
                : '';
        }

        if ($object instanceof Organization && $object->getSlug()) {
            return $this->manager->isActive(name: 'profiles')
                ? $this->router->generate(
                    name: 'capco_organization_profile_show_all',
                    parameters: ['slug' => $object->getSlug(), '_locale' => $locale],
                    referenceType: $referenceType
                )
                : '';
        }
        if ($object instanceof PendingOrganizationInvitation && $object->getToken()) {
            return $this->router->generate(
                name: 'capco_app_organization_invitation',
                parameters: ['token' => $object->getToken(), '_locale' => $locale],
                referenceType: $referenceType
            );
        }

        if (false !== ($url = $this->generateOpinionOrProposalRoute(object: $object, absolute: $absolute))) {
            return $url;
        }

        return '';
    }

    public function getAdminObjectUrl($object, bool $absolute = false): string
    {
        if (!$object) {
            return '';
        }

        $referenceType = $absolute ? RouterInterface::ABSOLUTE_URL : RouterInterface::RELATIVE_PATH;
        if ($object instanceof Source) {
            return $this->router->generate(
                name: 'admin_capco_app_source_show',
                parameters: ['id' => $object->getId()],
                referenceType: $referenceType
            );
        }

        if ($object instanceof Argument) {
            return $this->router->generate(
                name: 'admin_capco_app_argument_show',
                parameters: ['id' => $object->getId()],
                referenceType: $referenceType
            );
        }

        if ($object instanceof Comment) {
            return $this->getAdminObjectUrl(object: $object->getRelatedObject(), absolute: $absolute);
        }

        if ($object instanceof Opinion) {
            // Sonata route retained during the Admin Next migration rollout: see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
            return $this->router->generate(
                name: 'admin_capco_app_opinion_edit',
                parameters: ['id' => $object->getId()],
                referenceType: $referenceType
            );
        }

        if ($object instanceof OpinionVersion) {
            return $this->router->generate(
                name: 'admin_capco_app_opinionversion_show',
                parameters: ['id' => $object->getId()],
                referenceType: $referenceType
            );
        }

        if ($object instanceof Proposal) {
            return $this->router->generate(
                name: 'admin_capco_app_proposal_edit',
                parameters: ['id' => $object->getId()],
                referenceType: $referenceType
            );
        }

        return '';
    }

    // The back office reporting list opens the details of the reporting given in `?id=`
    public function getReportedUrl(int|string $reportingId, bool $absolute = false): string
    {
        $path = '/admin-next/reporting?id=' . rawurlencode(string: (string) $reportingId);
        if (!$absolute) {
            return $path;
        }

        // Read from the router context: the e-mail can be sent outside of an HTTP request
        $context = $this->router->getContext();

        return "{$context->getScheme()}://{$context->getHost()}{$path}";
    }
}
