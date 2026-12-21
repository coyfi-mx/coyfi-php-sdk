<?php

namespace Coyfi;

class Coyfi
{
    private static $key;
    private static $secret;
    private static $apiUrl;

    /**
     * @param  string|null  $apiUrl  URL base de la API. Si es null se usa COYFI_API_URL o el default de config/sdk.php.
     */
    public static function setup($key, $secret, $apiUrl = null)
    {
        self::$key = $key;
        self::$secret = $secret;
        self::$apiUrl = $apiUrl;
    }

    /**
     * URL base efectiva, siempre con "/" final para que las rutas relativas (p. ej. "cfdi") se resuelvan bien.
     */
    public static function getApiUrl(): string
    {
        $url = self::$apiUrl ?: self::config('sdk.api_url');

        return rtrim($url, '/') . '/';
    }

    public static function getKey()
    {
        return self::$key;
    }

    public static function getSecret()
    {
        return self::$secret;
    }

    public static function config($key = null)
    {
        $names = explode('.', $key);
        $file_name = array_shift($names);
        $config = include __DIR__ . "/../config/{$file_name}.php";

        $config_value = $config;
        while ($config_key = array_shift($names)) {
            $config_value = $config_value[$config_key] ?? null;
        }

        return $config_value;
    }

    public static function env($key, $default = null)
    {
        $env = $_ENV[$key] ?? $_SERVER[$key] ?? null;
        if ($env === null) {
            $env = getenv($key);
            $env = $env === false ? null : $env;
        }

        return $env === null || $env === '' ? $default : $env;
    }
}
