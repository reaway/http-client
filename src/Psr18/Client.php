<?php

declare(strict_types=1);

namespace HttpClient\Psr18;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use HttpClient\Psr7\Response;
use HttpClient\Psr7\Stream;

class Client implements ClientInterface
{
    private array $options = [
        'follow_redirects' => true,
        'timeout' => 30,
        'connect_timeout' => 10,
        'verify_ssl' => true,
    ];

    public function __construct(array $options = [])
    {
        $this->options = array_merge($this->options, $options);
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $ch = curl_init();

        $this->configureCurl($ch, $request);
        $response = curl_exec($ch);

        if ($response === false) {
            throw new NetworkException(
                $request,
                curl_error($ch),
                curl_errno($ch),
            );
        }

        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $headerString = substr($response, 0, $headerSize);
        $bodyString = substr($response, $headerSize);

        $headers = $this->parseHeaders($headerString);
        $protocolVersion = $this->parseProtocolVersion($headerString);

        $body = Stream::createFromString($bodyString);

        return new Response($httpCode, $headers, $body, $protocolVersion);
    }

    private function configureCurl($ch, RequestInterface $request): void
    {
        curl_setopt($ch, CURLOPT_URL, (string)$request->getUri());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $this->options['follow_redirects']);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->options['timeout']);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->options['connect_timeout']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->options['verify_ssl']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->options['verify_ssl'] ? 2 : 0);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $request->getMethod());

        $headers = [];
        foreach ($request->getHeaders() as $name => $values) {
            $headers[] = $name . ': ' . implode(', ', $values);
        }
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $body = $request->getBody();
        if ($body->getSize() > 0) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, (string)$body);
        }
    }

    private function parseHeaders(string $headerString): array
    {
        $headers = [];
        $lines = explode("\r\n", trim($headerString));

        foreach ($lines as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $headers[trim($name)][] = trim($value);
            }
        }

        return $headers;
    }

    private function parseProtocolVersion(string $headerString): string
    {
        if (preg_match('/HTTP\/(\d\.\d)/', $headerString, $matches)) {
            return $matches[1];
        }
        return '1.1';
    }
}
