<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Mailer\Message\User\ContactMessage;
use Capco\UserBundle\Entity\User;

final class ContactNotifier extends BaseNotifier
{
    public function onContact(
        string $recipientEmail,
        string $senderEmail,
        string $senderName,
        string $message,
        string $object,
        string $title
    ): void {
        $message = [
            'object' => $object,
            'title' => $title,
            'message' => $message,
        ];
        $params = [
            'senderName' => $senderName ?: 'Anonyme',
            'senderEmail' => $senderEmail,
        ];
        $recipient = new User();
        $recipient->setEmail(email: $recipientEmail); // todo set locale
        $this->mailer->createAndSendMessage(
            type: ContactMessage::class,
            element: $message,
            params: $params,
            recipient: $recipient,
            recipientEmail: null,
            replyTo: $senderEmail
        );
    }
}
