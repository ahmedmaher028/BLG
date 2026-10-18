<?php

function env($key, $default = null)
{
    static $variables = null;

    if ($variables == null) {
        $envFile = dirname(__DIR__) . '/.env';
        $variables = parse_ini_file($envFile, false, INI_SCANNER_RAW)??[];
    }

    return $variables[$key] ?? $default;
}