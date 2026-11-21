<?php

namespace InnStudio\Prober\Components\UserConfig;

use InnStudio\Prober\Components\Utils\UtilsApi;
use InnStudio\Prober\Components\Utils\UtilsTomlParser;

final class UserConfigApi
{
    private static $conf = null;

    private static $defaults = [
        'disabled' => [],
        'temperature_sensors' => [],
        'server_benchmark_cd' => 60,
        'curl_connect_timeout' => 8,
        'curl_timeout' => 10,
        'curl_ua' => 'Mozilla/5.0 (X11; Linux x86_64; rv:160.0) Gecko/20100101 Firefox/160.0',
        'nodes' => [],
    ];

    private static $filename = 'xconfig.toml';

    public static function get($id = null)
    {
        self::setConf();

        if (null !== $id) {
            return array_key_exists($id, self::$conf) ? self::$conf[$id] : null;
        }

        return self::$conf;
    }

    private static function getFilePath()
    {
        if ( !\defined('XPROBER_DIR')) {
            return '';
        }
        $filename = self::$filename;
        if (\defined('XPROBER_IS_DEV') && XPROBER_IS_DEV) {
            $path = \dirname(XPROBER_DIR) . "/dev/{$filename}";
            if ( !file_exists($path) || !is_readable($path)) {
                return '';
            }

            return $path;
        }
        $path = XPROBER_DIR . "/{$filename}";
        if ( !file_exists($path) || !is_readable($path)) {
            return '';
        }

        return $path;
    }

    private static function setConf()
    {
        if (null !== self::$conf) {
            return;
        }

        $path = self::getFilePath();

        if ( !$path) {
            self::$conf = self::$defaults;

            return;
        }

        $content = file_get_contents($path);

        if ( !$content) {
            self::$conf = self::$defaults;

            return;
        }

        // toml
        $conf = UtilsTomlParser::parse($content);

        if ( !$conf) {
            self::$conf = self::$defaults;

            return;
        }
                $result = [];

        foreach ($conf as $k => $v) {
            $k = UtilsApi::camelToSnake($k);
            $result[$k] = $v;
        }

        self::$conf = array_merge(self::$defaults, $result);
    }

    public static function isDisabled($id)
    {
        $disabled = self::get('disabled');

        return is_array($disabled) && in_array($id, $disabled, true);
    }

    public static function curlConnectTimeout()
    {
        $v = self::get('curl_connect_timeout');

        return is_numeric($v) ? (int) $v : self::$defaults['curl_connect_timeout'];
    }

    public static function curlTimeout()
    {
        $v = self::get('curl_timeout');

        return is_numeric($v) ? (int) $v : self::$defaults['curl_timeout'];
    }

    public static function curlUa()
    {
        $v = self::get('curl_ua');

        return is_string($v) && '' !== $v ? $v : self::$defaults['curl_ua'];
    }

    public static function temperatureSensors()
    {
        $v = self::get('temperature_sensors');

        return is_array($v) ? $v : self::$defaults['temperature_sensors'];
    }

    public static function serverBenchmarkCd()
    {
        $v = self::get('server_benchmark_cd');

        return is_numeric($v) ? (int) $v : self::$defaults['server_benchmark_cd'];
    }

    public static function nodes()
    {
        $v = UserConfigApi::get('nodes');

        return is_array($v) ? $v : self::$defaults['nodes'];
    }
}
