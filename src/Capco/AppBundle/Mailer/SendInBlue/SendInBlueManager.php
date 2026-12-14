<?php

namespace Capco\AppBundle\Mailer\SendInBlue;

use Capco\UserBundle\Entity\User;
use Psr\Log\LoggerInterface;
use SendinBlue\Client\ApiException;
use SendinBlue\Client\Model\CreateContact;
use SendinBlue\Client\Model\GetExtendedContactDetails;
use SendinBlue\Client\Model\UpdateContact;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * call sendinblue API https://github.com/sendinblue/APIv3-php-library.
 */
class SendInBlueManager
{
    final public const SKIPPED_ENV = 'test';
    protected static ?UpdateContact $updater = null;
    protected static ?CreateContact $contactMaker = null;
    private readonly int $listId;

    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly ContactsApi $apiInstance,
        private readonly LoggerInterface $logger,
        string $sendinblueNlListId
    ) {
        $this->listId = (int) $sendinblueNlListId;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws ApiException
     */
    public function addUserToSendInBlue(User $user, array $data = []): void
    {
        $contactMaker = $this->getContactMaker(email: $user->getEmail());
        if ($contactMaker) {
            $contactMaker->setEmail(email: $user->getEmail());
            $contactMaker->setListIds(listIds: [$this->listId]);
            $data = array_merge(
                [
                    'firstName' => $user->getFirstname(),
                    'lastname' => $user->getLastname(),
                ],
                $data
            );
            $contactMaker->setAttributes(attributes: (object) $data);
            $this->apiInstance->getSendInBlueApi()->createContact(createContact: $contactMaker);
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws ApiException
     */
    public function addEmailToSendInBlue(string $email, array $data = []): void
    {
        $contactMaker = $this->getContactMaker(email: $email);
        if ($contactMaker) {
            $contactMaker->setEmail(email: $email);
            $contactMaker->setListIds(listIds: [$this->listId]);
        }
        if ($data) {
            $contactMaker->setAttributes(attributes: (object) $data);
        }

        $this->apiInstance->getSendInBlueApi()->createContact(createContact: $contactMaker);
    }

    /**
     * @throws ApiException
     */
    public function deleteUserFromSendInBlue(string $email): void
    {
        if (self::SKIPPED_ENV === $this->kernel->getEnvironment()) {
            return;
        }
        $contact = $this->getContact(email: $email);
        if ($contact && \in_array(needle: $this->listId, haystack: $contact->getListIds())) {
            $this->apiInstance->getSendInBlueApi()->deleteContact(identifier: $email);
        }
    }

    /** $user is a User or email.
     */
    public function blackListUser(string $email): void
    {
        try {
            $updateContact = $this->getUpdater(email: $email);
            if ($updateContact) {
                $updateContact->setEmailBlacklisted(emailBlacklisted: true);
                $this->apiInstance->getSendInBlueApi()->updateContact(identifier: $email, updateContact: $updateContact);
            }
        } catch (ApiException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());
        }
    }

    public function getContact(string $email): ?GetExtendedContactDetails
    {
        try {
            return $this->apiInstance->getSendInBlueApi()->getContactInfo(identifier: $email);
        } catch (ApiException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());
        }

        return null;
    }

    public function unBlockContact(string $email): void
    {
        try {
            $updateContact = $this->getUpdater(email: $email);
            if ($updateContact) {
                $updateContact->setEmailBlacklisted(emailBlacklisted: false);
                $this->apiInstance->getSendInBlueApi()->updateContact(identifier: $email, updateContact: $updateContact);
            }
        } catch (ApiException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());
        }
    }

    private function contactIsBlocked(string $email): bool
    {
        try {
            $contact = $this->getContact(email: $email);

            return $contact && $contact->getEmailBlacklisted();
        } catch (ApiException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            return false;
        }
    }

    private function getUpdater($email): ?UpdateContact
    {
        if (self::SKIPPED_ENV === $this->kernel->getEnvironment()) {
            return null;
        }

        $contact = $this->getContact(email: $email);
        if ($contact && \in_array(needle: $this->listId, haystack: $contact->getListIds())) {
            if (null === static::$updater) {
                static::$updater = new UpdateContact();
            }
        }

        return static::$updater;
    }

    private function getContactMaker($email): ?CreateContact
    {
        if (self::SKIPPED_ENV === $this->kernel->getEnvironment()) {
            return null;
        }
        if ($this->contactIsBlocked(email: $email)) {
            $this->unBlockContact(email: $email);

            return null;
        }
        if (null === static::$contactMaker) {
            static::$contactMaker = new CreateContact();
        }

        return static::$contactMaker;
    }
}
