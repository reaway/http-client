<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use HttpClient\HttpClient;
use HttpClient\Psr17\RequestFactory;
use HttpClient\Psr17\StreamFactory;
use HttpClient\Psr18\Client;

// 创建 HttpClient 实例
$client = new HttpClient(
    new Client(), // PSR-18 ClientInterface
    new RequestFactory(), // PSR-17 RequestFactoryInterface
    new StreamFactory() // PSR-17 StreamFactoryInterface
);

// ========== GET 请求示例 ==========
try {
    $response = $client->get(
        'http://localhost/env.php',
        ['page' => 1, 'limit' => 10],             // URL 查询参数
        ['Authorization' => 'Bearer your-token']  // 自定义请求头
    );

    echo "GET 请求状态码: " . $response->getStatusCode() . "\n";
    echo "响应内容: " . (string)$response->getBody() . "\n\n";
} catch (\Exception $e) {
    echo "GET 请求错误: " . $e->getMessage() . "\n";
}

// ========== POST 表单请求示例 ==========
try {
    $response = $client->postForm(
        'http://localhost/env.php',
        [
            'name' => '张三',
            'email' => 'zhangsan@example.com',
            'age' => 25
        ],
        ['Authorization' => 'Bearer your-token']
    );

    echo "POST 表单请求状态码: " . $response->getStatusCode() . "\n";
    echo "响应内容: " . (string)$response->getBody() . "\n\n";
} catch (\Exception $e) {
    echo "POST 表单请求错误: " . $e->getMessage() . "\n";
}

// ========== POST JSON 请求示例 ==========
try {
    $response = $client->postJson(
        'http://localhost/env.php',
        [
            'name' => '李四',
            'email' => 'lisi@example.com',
            'age' => 30,
            'address' => [
                'city' => '北京',
                'street' => '朝阳区'
            ]
        ],
        ['Authorization' => 'Bearer your-token']
    );

    echo "POST JSON 请求状态码: " . $response->getStatusCode() . "\n";
    echo "响应内容: " . (string)$response->getBody() . "\n\n";
} catch (\Exception $e) {
    echo "POST JSON 请求错误: " . $e->getMessage() . "\n";
}

// ========== 文件上传示例 ==========
try {
    $response = $client->postMultipart(
        'http://localhost/env.php',
        // 普通表单字段
        [
            'description' => '这是一个文件上传测试',
            'category' => 'images'
        ],
        // 文件字段 - 方式1: 使用关联数组
        [
            'avatar' => [
                'path' => __DIR__ . '/baidu.gif',
                'filename' => 'baidu.gif',
                'type' => 'image/jpeg'
            ],
//            'document' => [
//                'path' => '/path/to/document.pdf',
//                'filename' => 'report.pdf',
//                'type' => 'application/pdf'
//            ]
        ],
        // 文件字段 - 方式2: 使用索引数组 (简写)
        // 'file' => ['/path/to/file.zip', 'archive.zip', 'application/zip']
        ['Authorization' => 'Bearer your-token']
    );

    echo "文件上传请求状态码: " . $response->getStatusCode() . "\n";
    echo "响应内容: " . (string)$response->getBody() . "\n\n";
} catch (\Exception $e) {
    echo "文件上传请求错误: " . $e->getMessage() . "\n";
}