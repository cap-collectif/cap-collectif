<?php

namespace Capco\AdminBundle\Admin;

class EventAdmin extends AbstractAdmin
{
    /**
     * @return list<string>
     */
    public function getFeatures()
    {
        return ['calendar'];
    }

    protected function configure(): void
    {
        $this->setTemplates(templates: [
            'list' => '@CapcoAdmin/Event/list.html.twig',
            'create' => '@CapcoAdmin/Event/create.html.twig',
        ]);
    }
}
