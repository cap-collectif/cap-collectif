<?php

namespace Capco\AppBundle\Enum;

final class HomePageSectionErrorCode
{
    final public const NOT_FOUND = 'NOT_FOUND';
    final public const TITLE_REQUIRED = 'TITLE_REQUIRED';
    final public const VALUE_TOO_LONG = 'VALUE_TOO_LONG';
    final public const STEP_REQUIRED = 'STEP_REQUIRED';
    // Projects, projects map and carrousel sections are configured on their own page
    final public const NOT_EDITABLE = 'NOT_EDITABLE';
    // Only custom sections can be deleted
    final public const NOT_DELETABLE = 'NOT_DELETABLE';
    // The first section cannot move up, nor the last one down
    final public const CANNOT_MOVE = 'CANNOT_MOVE';
}
