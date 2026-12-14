<?php

namespace Capco\AppBundle\Form\EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

class NoCommentWhenPrivateSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents()
    {
        return [FormEvents::POST_SUBMIT => 'postSubmit'];
    }

    public function postSubmit(FormEvent $event)
    {
        $form = $event->getForm();
        if ($form->has(name: 'comment') && $form->has(name: 'private')) {
            $comment = $form->get(name: 'comment')->getData();
            $private = $form->get(name: 'private')->getData();
            if (!empty($comment) && true === $private) {
                $form['private']->addError(
                    error: new FormError(message: 'You can not add a comment when voting anonymously.')
                );
            }
        }
    }
}
