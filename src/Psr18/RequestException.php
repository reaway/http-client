<?php

declare(strict_types=1);

namespace HttpClient\Psr18;

use Throwable;
use RuntimeException;
use Psr\Http\Client\RequestExceptionInterface;
use Psr\Http\Message\RequestInterface;

class RequestException extends RuntimeException implements RequestExceptionInterface
{
    public function __construct(
        private RequestInterface $request,
        string                   $message = '',
        int                      $code = 0,
        ?Throwable               $previous = null,
    )
    {
        parent::__construct($message, $code, $previous);
    }

    public function getRequest(): RequestInterface
    {
        return $this->request;
    }
}