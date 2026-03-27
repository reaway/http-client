<?php

declare(strict_types=1);

namespace HttpClient\Psr18;

use RuntimeException;
use Psr\Http\Client\ClientExceptionInterface;

class ClientException extends RuntimeException implements ClientExceptionInterface
{
}