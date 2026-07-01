<?php

namespace Support\Core;

use Illuminate\Http\Client\RequestException;

abstract class AbstractManager
{
    protected bool $throw = true;

    public function setThrow(bool $value = true)
    {
        $this->throw = $value;

        return $this;
    }

    /**
     * 回應處理
     *
     * @param  \Illuminate\Http\Client\Response|\LINE\LINEBot\Response $response
     * @return \Illuminate\Http\Client\Response
     */
    protected function response(\Illuminate\Http\Client\Response|\LINE\LINEBot\Response|array $response): \Illuminate\Http\Client\Response
    {
        if ($response instanceof \LINE\LINEBot\Response) {
            $response = new \Illuminate\Http\Client\Response(new \GuzzleHttp\Psr7\Response($response->getHTTPStatus(), $response->getHeaders(), $response->getRawBody()));
        } elseif (is_array($response)) {
            $response = new \Illuminate\Http\Client\Response(new \GuzzleHttp\Psr7\Response(200, [], json_encode($response)));
        }

        if (!$response->ok() && $this->throw) throw new RequestException($response);

        return $response;
    }
}
