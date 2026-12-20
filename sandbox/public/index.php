<?php

use App\Kernel;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel(getenv('APP_ENV') ?: $context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
