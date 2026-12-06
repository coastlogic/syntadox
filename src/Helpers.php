<?php

use Illuminate\Support\Facades\Config;

if (! function_exists('syntadox_value')) {
    function syntadox_value(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}
