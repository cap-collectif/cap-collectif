<?php

declare(strict_types=1);

defined(constant_name: 'CASTOR_USE_CHDIR') || define(constant_name: 'CASTOR_USE_CHDIR', value: true);

use function Castor\import;

require_once __DIR__ . '/.castor/helpers.php';

require_once __DIR__ . '/.castor/shared/app.php';

require_once __DIR__ . '/.castor/shared/database.php';

require_once __DIR__ . '/.castor/shared/infrastructures.php';

require_once __DIR__ . '/.castor/shared/qa.php';

import(__DIR__ . '/.castor/infrastructures.php');
import(__DIR__ . '/.castor/database.php');
import(__DIR__ . '/.castor/app.php');
import(__DIR__ . '/.castor/qa.php');
import(__DIR__ . '/.castor/system.php');
