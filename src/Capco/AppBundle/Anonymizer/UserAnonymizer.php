<?php

namespace Capco\AppBundle\Anonymizer;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalAuthorDataLoader;
use Capco\AppBundle\Repository\MailingListUserRepository;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\NewsletterSubscriptionRepository;
use Capco\AppBundle\Repository\UserGroupRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Gedmo\Sluggable\SluggableListener;
use Psr\Log\LoggerInterface;

class UserAnonymizer
{
    final public const CANNOT_DELETE_USER_PROFILE_IMAGE = 'Cannot delete user profile image !';

    /** @var array<string, array<int, object>> */
    private array $sluggableListeners = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserGroupRepository $groupRepository,
        private readonly NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        private readonly LoggerInterface $logger,
        private readonly ProposalAuthorDataLoader $proposalAuthorDataLoader,
        private readonly MediaRepository $mediaRepository,
        private readonly MailingListUserRepository $mailingListUserRepository
    ) {}

    public function anonymize(User $user): void
    {
        $this->disableSluggableListeners();

        try {
            $newsletter = $this->newsletterSubscriptionRepository->findOneBy(criteria: [
                'email' => $user->getEmail(),
            ]);
            $userGroups = $this->groupRepository->findBy(criteria: ['user' => $user]);

            if ($newsletter) {
                $this->em->remove($newsletter);
            }

            if ($userGroups) {
                foreach ($userGroups as $userGroup) {
                    $this->em->remove($userGroup);
                }
            }

            $user->setEmail(email: null);
            $user->setEmailCanonical(emailCanonical: null);
            $user->setUsername(username: 'global.user.anonymized');
            $user->setDeletedAccountAt(date: new \DateTime());
            $user->setPlainPassword(plainPassword: null);
            $user->clearLastLogin();
            // Set a unique, non-PII slug without triggering Gedmo sluggable (disabled above).
            $user->setSlug(slug: sprintf('deleted-%s', $user->getId()));

            $user->setFacebookId(facebook_id: null);
            $user->setFacebookUrl(facebookUrl: null);
            $user->setFacebookAccessToken(facebook_access_token: null);
            $user->setCasId(casId: null);
            $user->setTwitterId(twitter_id: null);
            $user->setTwitterUrl(twitterUrl: null);
            $user->setTwitterAccessToken(twitter_access_token: null);
            $user->setOpenId(openId: null);
            $user->setOpenIdAccessToken(accessToken: null);
            $user->setFranceConnectId(franceConnectId: null);
            $user->setFranceConnectData(franceConnectData: null);
            $user->setFranceConnectAccessToken(accessToken: null);

            $user->setAddress(address: null);
            $user->setAddress2(address2: null);
            $user->setZipCode(zipCode: null);
            $user->setNeighborhood(neighborhood: null);
            $user->setPhone(phone: null);
            $user->setCity(city: null);
            $user->setBiography(biography: null);
            $user->setDateOfBirth(dateOfBirth: null);
            $user->setFirstname(firstname: null);
            $user->setUsageFirstname(usageFirstname: null);
            $user->setUsageLastname(usageLastname: null);
            $user->setLastname(lastname: null);
            $user->setWebsite(website: null);
            $user->setGender(gender: null);
            $user->setLocale(locale: null);
            $user->setLocked(value: true);
            $user->setOpenIdSessionsId(openIdSessionsId: []);

            $user->setConsentExternalCommunication(consentExternalCommunication: false);
            $user->setConsentInternalCommunication(consentInternalCommunication: false);
            $user->setEmailConfirmationSentAt(date: null);

            if ($user->getMedia()) {
                try {
                    $this->removeObjectMedia(object: $user);
                } catch (\Exception $e) {
                    $this->logger->error(message: __METHOD__ . ' : ' . $e->getMessage());

                    throw new \Exception(message: self::CANNOT_DELETE_USER_PROFILE_IMAGE);
                }
            }

            $contributions = $user->getContributions();
            foreach ($contributions as $contribution) {
                if ($contribution instanceof Proposal) {
                    $this->proposalAuthorDataLoader->invalidate(proposal: $contribution);
                }
            }

            foreach ($user->getMemberOfOrganizations() as $memberOfOrganization) {
                $this->em->remove($memberOfOrganization);
            }

            $this->removeFromMailingLists(user: $user);

            $this->em->flush();
        } finally {
            $this->enableSluggableListeners();
        }
    }

    public function removeObjectMedia($object): void
    {
        /** @var Media $media */
        $media = $this->mediaRepository->find(id: $object->getMedia()->getId());
        $this->removeMedia(media: $media);
        $object->setMedia(null);
    }

    public function removeMedia(Media $media): void
    {
        $this->em->remove($media);
    }

    public function removeFromMailingLists(User $user): void
    {
        $mailingListUsers = $this->mailingListUserRepository->getMailingListUserByUser(user: $user);
        foreach ($mailingListUsers as $mailingListUser) {
            $this->em->remove($mailingListUser);
        }
    }

    private function disableSluggableListeners(): void
    {
        $eventManager = $this->em->getEventManager();
        foreach ($eventManager->getListeners() as $eventName => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof SluggableListener) {
                    $this->sluggableListeners[$eventName][] = $listener;
                    $eventManager->removeEventListener(events: $eventName, listener: $listener);
                }
            }
        }
    }

    private function enableSluggableListeners(): void
    {
        if (empty($this->sluggableListeners)) {
            return;
        }

        $eventManager = $this->em->getEventManager();
        foreach ($this->sluggableListeners as $eventName => $listeners) {
            foreach ($listeners as $listener) {
                $eventManager->addEventListener(events: $eventName, listener: $listener);
            }
        }

        $this->sluggableListeners = [];
    }
}
