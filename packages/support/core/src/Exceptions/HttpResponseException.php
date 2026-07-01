<?php

namespace Support\Core\Exceptions;

use LINE\LINEBot\Response;

class HttpResponseException extends \Illuminate\Http\Exceptions\HttpResponseException
{
    public function __construct(Response $response)
    {
        $response = new \Illuminate\Http\Response(new \GuzzleHttp\Psr7\Response($response->getHTTPStatus(), $response->getHeaders(), $response->getRawBody()));

        parent::__construct($response);
    }
}
