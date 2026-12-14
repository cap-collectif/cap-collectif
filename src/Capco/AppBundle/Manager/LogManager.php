<?php

namespace Capco\AppBundle\Manager;

use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Gedmo\Loggable\Entity\LogEntry;
use Symfony\Contracts\Translation\TranslatorInterface;

class LogManager
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em
    ) {}

    public function getSentencesForLog(LogEntry $log)
    {
        $sentences = [];
        $username = $log->getUsername()
            ? $this->userRepository->findOneBy(criteria: ['slug' => $log->getUsername()])
            : null;
        // Update actions
        $logData = $log->getData();
        if ('update' === $log->getAction()) {
            if (isset($logData['parent'])) {
                $sentences[] = $this->makeSentence(action: 'move', username: $username);
            }
            if (isset($logData['published'])) {
                if (true === $log->getData()['published']) {
                    $sentences[] = $this->makeSentence(action: 'publish', username: $username);
                } else {
                    $sentences[] = $this->makeSentence(action: 'unpublish', username: $username);
                }
            }
            if (isset($logData['archived']) && true === $logData['archived']) {
                $sentences[] = $this->makeSentence(action: 'archive', username: $username);
            }
            if (isset($logData['notation'])) {
                $sentences[] = $this->makeSentence(action: 'note', username: $username);
            }
            if (isset($logData['comment'])) {
                $sentences[] = $this->makeSentence(action: 'comment', username: $username);
            }
            if (isset($logData['title']) || isset($logData['body'])) {
                $sentences[] = $this->makeSentence(action: 'update', username: $username);
            }
            if (isset($logData['division'])) {
                $sentences[] = $this->makeSentence(action: 'divide', username: $username);
            }

            return $sentences;
        }

        // Delete or create actions
        $sentences[] = $this->makeSentence(action: $log->getAction(), username: $username);

        return $sentences;
    }

    public function getLogEntries($entity)
    {
        return $this->em->getRepository('GedmoLoggable:LogEntry')->getLogEntries($entity);
    }

    public function makeSentence($action, $username)
    {
        if ('update' === $action) {
            return $this->translator->trans(
                id: 'logs.synthesis.sentence.update',
                parameters: ['author' => $username],
                domain: 'CapcoAppBundle'
            );
        }

        return $this->translator->trans(id: "synthesis.logs.sentence.{$action}", parameters: [], domain: 'CapcoAppBundle');
    }
}
