<?php

namespace InnStudio\Prober\Components\TemperatureSensor;

use Exception;
use InnStudio\Prober\Components\UserConfig\UserConfigApi;
use InnStudio\Prober\Components\Utils\UtilsApi;

final class TemperatureSensorPoll
{
    public function render()
    {
        $id = TemperatureSensorConstants::ID;
        if (UserConfigApi::isDisabled($id)) {
            return [
                $id => null,
            ];
        }
        $items = $this->getItems();
        $cpuTemp = $this->getCpuTemp();
        if (false !== $cpuTemp) {
            $items[] = [
                'id' => 'cpu',
                'name' => 'CPU',
                'celsius' => round($cpuTemp / 1000, 2),
            ];
        }

        return [
            $id => $items ?: null,
        ];
    }

    private function getItems()
    {
        $items = [];
        $urls = UserConfigApi::temperatureSensors();
        if (!$urls) {
            return [];
        }
        foreach ($urls as $url) {
            $content = UtilsApi::get_remote_contents($url);
            if (!$content) {
                continue;
            }
            $item = json_decode($content, true);
            if (!$item || !\is_array($item)) {
                continue;
            }
            $items[] = $item;
        }

        return $items;
    }

    private function getCpuTemp()
    {
        try {
            $path = '/sys/class/thermal/thermal_zone0/temp';
            if (!is_readable($path)) {
                return false;
            }

            return (float) file_get_contents($path);
        } catch (Exception $e) {
            return false;
        }
    }
}
