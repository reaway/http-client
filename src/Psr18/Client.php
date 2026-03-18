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
        'timeout' => 30,
        'follow_redirects' => true,
        'verify_ssl' => true,
    ];

    public function __construct(array $options = [])
    {
        $this->options = array_merge($this->options, $options);
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $ch = curl_init();

        if ($ch === false) {
            throw new ClientException('Failed to initialize cURL');
        }

        try {
            $this->setCurlOptions($ch, $request);
            $response = $this->executeRequest($ch);
        } finally {
            curl_close($ch);
        }

        return $response;
    }

    private function setCurlOptions($ch, RequestInterface $request): void
    {
        curl_setopt($ch, CURLOPT_URL, (string)$request->getUri());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $this->options['follow_redirects']);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->options['timeout']);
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

    private function executeRequest($ch): ResponseInterface
    {
        $result = curl_exec($ch);

        if ($result === false) {
            $error = curl_error($ch);
            $errno = curl_errno($ch);
            throw new ClientException("cURL error ($errno): $error");
        }

        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $headerString = substr($result, 0, $headerSize);
        $bodyString = substr($result, $headerSize);

        $headers = $this->parseHeaders($headerString);
        $protocolVersion = $this->parseProtocolVersion($headerString);

        $body = Stream::createFromString($bodyString);

        return new Response($httpCode, $headers, $body, $protocolVersion);
    }

    private function parseHeaders(string $headerString): array
    {
        $headers = [];
        $lines = explode("\r\n", trim($headerString));

        foreach ($lines as $line) {
            if (strpos($line, 'HTTP/') === 0) {
                continue;
            }

            $pos = strpos($line, ':');
            if ($pos !== false) {
                $name = trim(substr($line, 0, $pos));
                $value = trim(substr($line, $pos + 1));
                if (!isset($headers[$name])) {
                    $headers[$name] = [];
                }
                $headers[$name][] = $value;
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
