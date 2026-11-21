<?php

namespace InnStudio\Prober\Components\ServerBenchmark;

use Exception;
use InnStudio\Prober\Components\Rest\RestResponse;
use InnStudio\Prober\Components\Rest\StatusCode;
use InnStudio\Prober\Components\UserConfig\UserConfigApi;

final class ServerBenchmarkPerformanceAction
{
    public function render($action)
    {
        if ('benchmarkPerformance' !== $action) {
            return;
        }
        if (UserConfigApi::isDisabled('myServerBenchmark')) {
            (new RestResponse())
                ->setStatus(StatusCode::FORBIDDEN)
                ->end();
        }
        $this->renderMarks();
    }

    private function renderMarks()
    {
        set_time_limit(0);
        $expiresAt = ServerBenchmarkApi::getExpiresAt();
        $response = new RestResponse();

        if ($expiresAt > time()) {
            $response
                ->setStatus(StatusCode::TOO_MANY_REQUESTS)
                ->setData([
                    'expiresAt' => $expiresAt,
                ])
                ->end();
        }

        ServerBenchmarkApi::setExpiresAt();
        ServerBenchmarkApi::setRunning(true);
        $marks = null;

        // start benchmark
        try {
            $marks = ServerBenchmarkApi::getScore();
        } catch (Exception $e) {
            // pass, php5.4 has not finally
        }
        // end benchmark

        ServerBenchmarkApi::setRunning(false);

        if (!$marks) {
            $response
                ->setStatus(StatusCode::INTERNAL_SERVER_ERROR)
                ->end();
        }

        $response
            ->setData([
                'marks' => $marks,
            ])
            ->end();
    }
}
