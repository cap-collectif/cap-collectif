<?php

declare(strict_types=1);

namespace Capco\AppBundle\Enum;

enum ResetPasswordErrorCode: string
{
    case InvalidOrExpiredToken = 'INVALID_OR_EXPIRED_TOKEN';
    case InvalidPassword = 'INVALID_PASSWORD';
    case PasswordChangedLoginUnavailable = 'PASSWORD_CHANGED_LOGIN_UNAVAILABLE';
}
