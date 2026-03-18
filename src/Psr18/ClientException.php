<?php

declare(strict_types=1);

namespace HttpClient\Psr18;

use Psr\Http\Client\ClientExceptionInterface;
use RuntimeException;

class ClientException extends RuntimeException implements ClientExceptionInterface
{
}
