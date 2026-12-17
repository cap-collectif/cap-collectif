<?php

declare(strict_types=1);

namespace Capco\UserBundle\Security;

enum PasswordResetTransition: string
{
    case Issue = 'issue';
    case Consume = 'consume';
    case Cancel = 'cancel';
}
