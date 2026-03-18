# HTTP Client

[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.0-8892BF.svg)](https://php.net/)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

基于 PHP cURL 的轻量级 HTTP 客户端库，支持 PSR-7、PSR-17 和 PSR-18 标准。

## 特性

- ✅ 兼容 PSR-7（HTTP 消息）
- ✅ 兼容 PSR-17（HTTP 工厂）
- ✅ 兼容 PSR-18（HTTP 客户端）
- ✅ 简单易用的 API
- ✅ 支持 GET、POST、JSON 和文件上传请求
- ✅ 自定义请求头
- ✅ 查询参数支持
- ✅ 基于流的文件上传（适合大文件）

## 安装

```bash
composer require reaway/http-client
```

## 环境要求

- PHP >= 8.0
- ext-curl

## 快速开始

```php
<?php

use HttpClient\HttpClient;
use HttpClient\Psr17\RequestFactory;
use HttpClient\Psr17\StreamFactory;
use HttpClient\Psr18\Client;

// 创建 HttpClient 实例
$client = new HttpClient(
    new Client(),           // PSR-18 ClientInterface
    new RequestFactory(),   // PSR-17 RequestFactoryInterface
    new StreamFactory()     // PSR-17 StreamFactoryInterface
);

// 发送 GET 请求
$response = $client->get('https://api.example.com/users');
echo $response->getBody();
```

## 使用说明

### GET 请求

```php
// 简单 GET 请求
$response = $client->get('https://api.example.com/users');

// 带查询参数
$response = $client->get(
    'https://api.example.com/users',
    ['page' => 1, 'limit' => 10],
    ['Authorization' => 'Bearer token']
);
```

### POST 请求（表单数据）

```php
$response = $client->post(
    'https://api.example.com/users',
    [
        'name' => '张三',
        'email' => 'zhangsan@example.com'
    ],
    ['Authorization' => 'Bearer token']
);
```

### POST 请求（JSON）

```php
$response = $client->postJson(
    'https://api.example.com/users',
    [
        'name' => '李四',
        'email' => 'lisi@example.com',
        'address' => [
            'city' => '北京',
            'street' => '朝阳区'
        ]
    ],
    ['Authorization' => 'Bearer token']
);
```

### POST 请求（multipart/form-data）

```php
$response = $client->postMultipart(
    'https://api.example.com/upload',
    // 普通表单字段
    ['description' => '文件上传测试'],
    // 文件字段 - 完整格式
    [
        'avatar' => [
            'path' => '/path/to/avatar.jpg',
            'filename' => 'avatar.jpg',
            'type' => 'image/jpeg'
        ],
        'document' => [
            'path' => '/path/to/document.pdf',
            'filename' => 'report.pdf',
            'type' => 'application/pdf'
        ]
    ],
    ['Authorization' => 'Bearer token']
);

// 文件字段简写格式
$response = $client->postMultipart(
    'https://api.example.com/upload',
    [],
    [
        'file' => ['/path/to/file.zip', 'archive.zip', 'application/zip']
    ]
);
```

### 设置默认请求头

```php
$client->setDefaultHeaders([
    'User-Agent' => 'MyApp/1.0',
    'X-API-Key' => 'your-api-key'
]);
```

### 发送原始请求

```php
use Psr\Http\Message\RequestInterface;

$request = $requestFactory->createRequest('GET', 'https://api.example.com/users');
$response = $client->send($request);
```

## API 参考

### HttpClient 方法

| 方法 | 描述 |
|------|------|
| `setDefaultHeaders(array $headers): self` | 设置默认请求头 |
| `get(string $url, array $headers = [], array $queryParams = []): ResponseInterface` | 发送 GET 请求 |
| `post(string $url, array $data = [], array $headers = []): ResponseInterface` | 发送 POST 请求（表单数据） |
| `postJson(string $url, array\|object $data, array $headers = []): ResponseInterface` | 发送 POST 请求（JSON） |
| `upload(string $url, array $fields = [], array $files = [], array $headers = []): ResponseInterface` | 发送 multipart/form-data 请求（文件上传） |
| `send(RequestInterface $request): ResponseInterface` | 发送原始 PSR-7 请求 |

## 测试

```bash
./vendor/bin/phpunit
```

## 许可证

本项目采用 MIT 许可证。
