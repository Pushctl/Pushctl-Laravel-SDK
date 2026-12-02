<?php

declare(strict_types=1);

use Illuminate\Support\Env;

return [

    'url' => Env::get('PUSHCTL_URL', 'https://pushctl.com'),

    'token' => Env::get('PUSHCTL_TOKEN'),

    'timeout' => filter_var(Env::get('PUSHCTL_TIMEOUT', 10), FILTER_VALIDATE_INT, ['options' => ['default' => 10]]),

];
