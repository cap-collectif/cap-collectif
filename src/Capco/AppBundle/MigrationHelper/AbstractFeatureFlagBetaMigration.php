<?php

namespace Capco\AppBundle\MigrationHelper;

abstract class AbstractFeatureFlagBetaMigration extends AbstractFeatureFlagMigration
{
    protected function getNewFlag(): ?string
    {
        return str_replace(search: 'unstable__', replace: 'beta__', subject: $this->getOldFlag());
    }
}
