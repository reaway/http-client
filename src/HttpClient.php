<?php

declare(strict_types=1);

namespace HttpClient;

use InvalidArgumentException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\StreamInterface;

/**
 * 基于 PSR-7, PSR-17, PSR-18 的 HTTP 客户端
 */
class HttpClient
{
    private ClientInterface $httpClient;
    private RequestFactoryInterface $requestFactory;
    private StreamFactoryInterface $streamFactory;

    /**
     * 默认请求头
     */
    private array $defaultHeaders = [];

    public function __construct(ClientInterface $httpClient, RequestFactoryInterface $requestFactory, StreamFactoryInterface $streamFactory)
    {
        $this->httpClient = $httpClient;
        $this->requestFactory = $requestFactory;
        $this->streamFactory = $streamFactory;
    }

    /**
     * 设置默认请求头
     */
    public function setDefaultHeaders(array $headers): self
    {
        $this->defaultHeaders = array_merge($this->defaultHeaders, $headers);
        return $this;
    }

    /**
     * 发送 GET 请求
     *
     * @param string $url 请求URL
     * @param array $query URL查询参数
     * @param array $headers 自定义请求头
     */
    public function get(string $url, array $query = [], array $headers = []): ResponseInterface
    {
        if (!empty($queryParams)) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }

        $request = $this->createRequest('GET', $url, $headers);

        return $this->send($request);
    }

    /**
     * 发送 POST 请求（原数据）
     *
     * @param string $url 请求 URL
     * @param StreamInterface $stream 表单数据
     * @param array $headers 自定义请求头
     */
    public function post(string $url, StreamInterface $stream, array $headers = []): ResponseInterface
    {
        $request = $this->createRequest('POST', $url, $headers);
        $request = $request
            ->withBody($stream);

        return $this->send($request);
    }

    /**
     * 发送 POST 请求（application/x-www-form-urlencoded数据）
     *
     * @param string $url 请求 URL
     * @param array $form 表单数据
     * @param array $headers 自定义请求头
     */
    public function postForm(string $url, array $form = [], array $headers = []): ResponseInterface
    {
        $headers['Content-Type'] = 'application/x-www-form-urlencoded';

        $body = http_build_query($form);
        $stream = $this->streamFactory->createStream($body);

        return $this->post($url, $stream, $headers);
    }

    /**
     * 发送 POST 请求（JSON数据）
     *
     * @param string $url 请求URL
     * @param array|object $data JSON数据
     * @param array $headers 自定义请求头
     */
    public function postJson(string $url, array|object $data, array $headers = [], int $jsonEncodeOptions = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE): ResponseInterface
    {
        $headers['Content-Type'] = 'application/json; charset=utf-8';

        $json = json_encode($data, $jsonEncodeOptions);
        $stream = $this->streamFactory->createStream($json);

        return $this->post($url, $stream, $headers);
    }

    /**
     * 发送 POST 请求（Multipart 表单，用于文件上传）
     *
     * @param string $url 请求 URL
     * @param array $fields 普通表单字段 [name => value]
     * @param array $files 文件字段 [name => ['path' => string, 'filename' => string, 'type' => string]]
     * @param array $headers 自定义请求头
     */
    public function postMultipart(string $url, array $fields = [], array $files = [], array $headers = []): ResponseInterface
    {
        $boundary = $this->generateBoundary();

        $headers['Content-Type'] = "multipart/form-data; boundary={$boundary}";
        $stream = $this->createMultipartStream($boundary, $fields, $files); // 创建流式请求体

        return $this->post($url, $stream, $headers);
    }

    /**
     * 创建请求对象
     */
    private function createRequest(string $method, string $url, array $headers = []): RequestInterface
    {
        $request = $this->requestFactory->createRequest($method, $url);

        // 应用默认请求头
        foreach ($this->defaultHeaders as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        // 应用自定义请求头
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $request;
    }


    /**
     * 发送原始请求
     */
    public function send(RequestInterface $request): ResponseInterface
    {
        return $this->httpClient->sendRequest($request);
    }

    /**
     * 生成 multipart boundary
     */
    private function generateBoundary(): string
    {
        return '----FormBoundary' . bin2hex(random_bytes(16));
    }

    /**
     * 构建 multipart 请求体（使用流式处理，适合大文件）
     *
     * @param string $boundary Boundary 字符串
     * @param array $fields 普通表单字段
     * @param array $files 文件字段
     */
    private function createMultipartStream(string $boundary, array $fields, array $files): StreamInterface
    {
        $stream = $this->streamFactory->createStream();
        $eol = "\r\n";

        // 添加普通字段
        foreach ($fields as $name => $value) {
            $stream->write("--{$boundary}{$eol}");
            $stream->write("Content-Disposition: form-data; name=\"{$name}\"{$eol}");
            $stream->write("{$eol}");
            $stream->write($value . $eol);
        }

        // 添加文件字段
        foreach ($files as $name => $file) {
            $filePath = $file['path'] ?? $file[0] ?? '';
            $filename = $file['filename'] ?? $file[1] ?? basename($filePath);
            $mimeType = $file['type'] ?? $file[2] ?? 'application/octet-stream';

            if (!file_exists($filePath) || !is_readable($filePath)) {
                throw new InvalidArgumentException("File not found or not readable: {$filePath}");
            }

            // 添加文件头部
            $stream->write("--{$boundary}{$eol}");
            $stream->write("Content-Disposition: form-data; name=\"{$name}\"; filename=\"{$filename}\"{$eol}");
            $stream->write("Content-Type: {$mimeType}{$eol}");
            $stream->write("{$eol}");

            // 使用 createStreamFromFile 读取文件内容（流式处理）
            $fileStream = $this->streamFactory->createStreamFromFile($filePath, 'r');
            while (!$fileStream->eof()) {
                $stream->write($fileStream->read(8192)); // 8KB 缓冲区
            }
            $fileStream->close();

            $stream->write($eol);
        }

        // 结束 boundary
        $stream->write("--{$boundary}--{$eol}");

        // 重置流指针到开始位置
        $stream->rewind();

        return $stream;
    }
}
