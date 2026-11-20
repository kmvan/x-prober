<?php

namespace InnStudio\Prober\Components\ServerBenchmark;

use InnStudio\Prober\Components\UserConfig\UserConfigApi;

class ServerBenchmarkApi
{
    public static function getExpiresAtPath()
    {
        static $path = '';

        if (!$path){
            $filename = 'xp-benchmark-expires-at.' . hash('crc32', __FILE__);
            $path = sys_get_temp_dir() . \DIRECTORY_SEPARATOR . $filename;
        }

        return $path;
    }

    public static function getRunningPath()
    {
        static $path = '';

        if (!$path){
            $filename = 'xp-benchmark-running.lock.' . hash('crc32', __FILE__);
            $path = sys_get_temp_dir() . \DIRECTORY_SEPARATOR . $filename;
        }

        return $path;
    }

    public static function setExpiresAt()
    {
        $expiresAt = time() + self::getCooldown();
        return (bool) file_put_contents(self::getExpiresAtPath(), (string) $expiresAt);
    }

    public static function setRunning($running)
    {
        return (bool) file_put_contents(self::getRunningPath(), $running ? '1' : '0');
    }

    public static function getExpiresAt()
    {
        if (!file_exists(self::getExpiresAtPath())){
            return 0;
        }

        $content = file_get_contents(self::getExpiresAtPath());
        return $content ? (int) $content : 0;
    }

    public static function isExpired()
    {
        if (!file_exists(self::getExpiresAtPath())){
            return true;
        }

        $content = file_get_contents(self::getExpiresAtPath());
        return $content ? (int) $content <= time() : true;
    }

    public static function isRunning()
    {
        if (!file_exists(self::getRunningPath())){
            return false;
        }

        $content = (string) file_get_contents(self::getRunningPath());

        // 当内容为 '1' 且文件修改时间的后 10 秒，则作为运行中
        if ('1' === $content && (filemtime(self::getRunningPath()) + 10) > time() ){
            return true;
        }

        return false;
    }

    public static function getScoreByTime($time)
    {
        return pow(10, 3) - (int) ($time * pow(10, 3));
    }

    public static function getCpuScore()
    {
        $hash = ['md5', 'sha512', 'sha256', 'crc32'];
        $start = microtime(true);
        $i = 0;

        while (microtime(true) - $start < 0.5) {
            foreach ($hash as $v) {
                hash($v, microtime());
            }
            ++$i;
        }

        return $i;
    }

    public static function getWriteScore()
    {
        $tmpDir = sys_get_temp_dir();
        $filename = 'xp-write-benchmark.' . hash('crc32', __FILE__ );

        if ( !is_writable($tmpDir)) {
            return 0;
        }

        $i = 0;
        $start = microtime(true);

        while (microtime(true) - $start < 0.5) {
            $path = "{$tmpDir}/{$filename}.{$i}";
            clearstatcache(true, $path);
            file_put_contents($path, microtime());
            unlink($path);
            ++$i;
        }

        return $i;
    }

    public static function getReadScore()
    {
        $tmpDir = sys_get_temp_dir();
        $filename = 'xp-read-benchmark.' . hash('crc32', __FILE__);
        $path = "{$tmpDir}/{$filename}";

        error_reporting(0);

        if ( !is_readable($tmpDir)) {
            error_reporting(\E_ALL);

            return 0;
        }

        $i = 0;
        $start = microtime(true);

        if ( !file_exists($path)) {
            file_put_contents($path, microtime());
        }

        while (microtime(true) - $start < 0.5) {
            clearstatcache(true, $path);
            file_get_contents($path);
            ++$i;
        }

        return $i;
    }

    public static function getScore()
    {
        return [
            'cpu' => self::getMedian(
                array_map(
                    function () {
                    return self::getCpuScore();
                },
                    range(1, 3)
                )
            ),
            'write' => self::getMedian(
                array_map(
                    function () {
                        return self::getWriteScore();
                    },
                    range(1, 3)
                )
            ),
            'read' => self::getMedian(
                array_map(
                    function () {
                        return self::getReadScore();
                    },
                    range(1, 3)
                )
            ),
        ];
    }

    private static function getCooldown()
    {
        return (int) UserConfigApi::get(ServerBenchmarkConstants::COOLDOWN_ID) ?: 60;
    }

    private static function getMedian(array $arr)
    {
        if (!$arr) {
            throw new \InvalidArgumentException('Cannot compute median of empty array');
        }

        $sort = $arr;
        sort($sort);
        $count = count($sort);
        $mid   = intdiv($count, 2);

        return $count % 2
            ? (float) $sort[$mid]
            : ($sort[$mid - 1] + $sort[$mid]) / 2;
    }
}
