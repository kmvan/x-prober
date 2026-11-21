<?php

namespace InnStudio\Prober\Components\Utils;

use InnStudio\Prober\Components\UserConfig\UserConfigApi;

final class UtilsApi
{
    public static function camelToSnake($str)
    {
        if (!is_string($str) || '' === $str) {
            return $str;
        }

        $str = preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $str);
        $str = preg_replace('/([a-z\d])([A-Z])/', '$1_$2', $str);

        return strtolower($str);
    }

    public static function get_remote_contents($url)
    {
        $connectTimeout = UserConfigApi::curlConnectTimeout();
        $timeout = UserConfigApi::curlTimeout();
        $ua = UserConfigApi::curlUa();

        if (\function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                \CURLOPT_URL => $url,
                \CURLOPT_FOLLOWLOCATION => true,
                \CURLOPT_RETURNTRANSFER => true,
                \CURLOPT_CONNECTTIMEOUT => $connectTimeout,
                \CURLOPT_TIMEOUT => $timeout,
                \CURLOPT_USERAGENT => $ua,
            ]);
            $res = curl_exec($ch);

            if (false === $res){
                self::compat_curl_close($ch);
                return false;
                }

            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            self::compat_curl_close($ch);

            return $status >= 200 && $status < 300 ? $res : false;
        }

        return file_get_contents(
            $url,
            false,
            stream_context_create([
                'http' => [
                    'method'  => 'GET',
                    'timeout' => $connectTimeout,
                    'header'  => $ua,
                ],
            ])
        );
    }

    public static function compat_curl_close($handle)
    {
        if (PHP_VERSION_ID < 80000 && is_resource($handle)) {
            curl_close($handle);
        }
    }

    public static function arrayFind(array $array, $callback)
    {
        foreach ($array as $value) {
            if (\call_user_func($callback, $value)) {
                return $value;
            }
        }
    }

    public static function jsonDecode($json, $depth = 512, $options = 0)
    {
        // search and remove comments like /* */ and //
        $json = preg_replace("#(/\\*([^*]|[\r\n]|(\\*+([^*/]|[\r\n])))*\\*+/)|([\\s\t]//.*)|(^//.*)#", '', $json);
        if (\PHP_VERSION_ID >= 50400) {
            return json_decode($json, true, $depth, $options);
        }
        if (\PHP_VERSION_ID >= 50300) {
            return json_decode($json, true, $depth);
        }

        return json_decode($json, true);
    }

    public static function setFileCacheHeader()
    {
        // 1 year expired
        $seconds = 3600 * 24 * 30 * 12;
        $ts = gmdate('D, d M Y H:i:s', (int) $_SERVER['REQUEST_TIME'] + $seconds) . ' GMT';
        header("Expires: {$ts}");
        header('Pragma: cache');
        header("Cache-Control: public, max-age={$seconds}");
    }

    public static function getErrNameByCode($code)
    {
        if (0 === (int) $code) {
            return '';
        }
        $levels = [
            \E_ALL => 'E_ALL',
            \E_USER_DEPRECATED => 'E_USER_DEPRECATED',
            \E_DEPRECATED => 'E_DEPRECATED',
            \E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            \E_USER_NOTICE => 'E_USER_NOTICE',
            \E_USER_WARNING => 'E_USER_WARNING',
            \E_USER_ERROR => 'E_USER_ERROR',
            \E_COMPILE_WARNING => 'E_COMPILE_WARNING',
            \E_COMPILE_ERROR => 'E_COMPILE_ERROR',
            \E_CORE_WARNING => 'E_CORE_WARNING',
            \E_CORE_ERROR => 'E_CORE_ERROR',
            \E_NOTICE => 'E_NOTICE',
            \E_PARSE => 'E_PARSE',
            \E_WARNING => 'E_WARNING',
            \E_ERROR => 'E_ERROR',
        ];
        $result = '';
        foreach ($levels as $number => $name) {
            if (($code & $number) === $number) {
                $result .= ('' !== $result ? ', ' : '') . $name;
            }
        }

        return $result;
    }

    public static function isWin()
    {
        return \PHP_OS === 'WINNT';
    }
}
