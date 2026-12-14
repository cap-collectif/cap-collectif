<?php

namespace Capco\AppBundle\Form\Type;

use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

class RelayNodeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder->addEventListener(eventName: FormEvents::PRE_SUBMIT, listener: function (FormEvent $formEvent) use (
            $options
        ) {
            $data = $formEvent->getData();
            $decodedData = null;

            if ($data) {
                if (true === $options['multiple']) {
                    $transform = function ($id) {
                        $id = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $id);

                        return \is_array(value: $id) ? $id['id'] : $id;
                    };

                    $decodedData = [];

                    foreach ($data as $key => $id2) {
                        $decodedData[$key] = $transform(id: $id2);
                    }
                } else {
                    $id = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $data);
                    $decodedData = \is_array(value: $id) ? $id['id'] : $id;
                }
            }
            $formEvent->setData(data: $decodedData);
        });
    }

    public function getParent()
    {
        return EntityType::class;
    }
}
