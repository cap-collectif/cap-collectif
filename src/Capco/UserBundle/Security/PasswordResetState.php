<?php

declare(strict_types=1);

namespace Capco\UserBundle\Security;

enum PasswordResetState: string
{
    case Idle = 'idle';
    case Active = 'active';
    case Expired = 'expired';
}
