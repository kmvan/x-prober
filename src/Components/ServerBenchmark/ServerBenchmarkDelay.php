<?php

namespace InnStudio\Prober\Components\ServerBenchmark;

final class ServerBenchmarkDelay
{
    public function delay()
        {
        $interval  = 1;
        $maxWait = 30; // 最长等待 1*30 秒
        $waited    = 0;

        while (ServerBenchmarkApi::isRunning()) {
            if ($waited >= $maxWait) {
                // 放弃等待
                return;
            }
            sleep($interval);
            $waited += $interval;
        }
    }
}
