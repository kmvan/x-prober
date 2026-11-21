<?php

namespace InnStudio\Prober\Components\Nodes;

use InnStudio\Prober\Components\Rest\RestResponse;
use InnStudio\Prober\Components\Rest\StatusCode;
use InnStudio\Prober\Components\Utils\UtilsApi;

final class NodesAction
{
    public function render($action)
    {
        if (NodesConstants::ID !== $action) {
            return;
        }
        $nodeId = filter_input(\INPUT_GET, 'nodeId');
        $response = new RestResponse();
        if ( !$nodeId) {
            $response
                ->setStatus(StatusCode::BAD_REQUEST)
                ->end();
        }
        $data = $this->getNodeData($nodeId);
        if ( !$data) {
            $response
                ->setStatus(StatusCode::NO_CONTENT)
                ->end();
        }
        $response
            ->setData($data)
            ->end();
    }

    private function getNodeData($nodeId)
    {
        $node = UtilsApi::arrayFind(
            NodesApi::getUserConfigNodes(),
            function ($item) use ($nodeId) {
                return isset($item['url'], $item['id']) && $item['id'] === $nodeId;
            }
        );
        if ( !$node) {
            return;
        }
        $isDev = \defined('XPROBER_IS_DEV') && XPROBER_IS_DEV;
        $url = $node['url'];
        $isRemote = (false === strpos($url, 'localhost') && false === strpos($url, '127.0.0.1'));
        $params = 'action=poll';
        $url = ($isDev && !$isRemote) ? "{$url}/api?{$params}" : "{$url}?{$params}";

        return $this->getRemoteData($url);
    }

    private function getRemoteData($url)
    {
        $content = UtilsApi::get_remote_contents($url);

        return $content ? json_decode($content) : null;
    }
}
