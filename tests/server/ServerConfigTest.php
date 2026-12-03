<?php

declare(strict_types=1);

namespace kuiper\jsonrpc\server;

use Laminas\Diactoros\ServerRequestFactory;
use kuiper\jsonrpc\config\JsonRpcServerConfiguration;
use kuiper\rpc\RpcServerConfiguration;
use kuiper\rpc\server\JsonRpcHttpRequestHandler;
use Psr\Http\Message\ServerRequestInterface;

/**
 * v0.9 服务端装配：JsonRpcServerConfiguration（shim，空定义）+ RpcServerConfiguration
 *（kuiper/rpc 包自动装配清单接入）提供服务注册、codec 与 HTTP 入口，
 * PSR-15 handler 端到端处理 JSON-RPC 请求。
 */
class ServerConfigTest extends \kuiper\jsonrpc\TestCase
{
    public function testHandleJsonRpcRequest(): void
    {
        $container = $this->createContainer([
            'application' => [
                // 严格 JSON-RPC 2.0 报文（v0.9 默认 codec 为 tars，v0.8 兼容）
                'rpc' => [
                    'server' => [
                        'codec' => 'default',
                    ],
                ],
            ],
        ], new RpcServerConfiguration(), new JsonRpcServerConfiguration());

        /** @var JsonRpcHttpRequestHandler $handler */
        $handler = $container->get(JsonRpcHttpRequestHandler::class);
        $response = $handler->handle($this->createRequest([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'calculator.add',
            'params' => [1, 2.1],
        ]));

        $this->assertEquals(200, $response->getStatusCode());
        // v0.9 的 HttpJsonRpcCodec 输出 result 数组（单返回值包装为单元素数组）
        $this->assertEquals([
            'jsonrpc' => '2.0',
            'id' => 1,
            'result' => [3.1],
        ], json_decode((string) $response->getBody(), true));
    }

    public function testHandleTarsCodecRequest(): void
    {
        // 默认 codec 为 tars：v0.8 服务协议，响应带 @extended
        $container = $this->createContainer([], new RpcServerConfiguration(), new JsonRpcServerConfiguration());
        /** @var JsonRpcHttpRequestHandler $handler */
        $handler = $container->get(JsonRpcHttpRequestHandler::class);
        $response = $handler->handle($this->createRequest([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'calculator.add',
            'params' => [1, 2],
            '@extended' => '1.0',
        ]));

        $this->assertEquals(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertEquals(3, $body['result'][0] ?? $body['result']);
        $this->assertEquals('1.0', $body['@extended'] ?? null);
    }

    public function testMalformedJsonReturnsParseError(): void
    {
        $container = $this->createContainer([], new RpcServerConfiguration(), new JsonRpcServerConfiguration());
        /** @var JsonRpcHttpRequestHandler $handler */
        $handler = $container->get(JsonRpcHttpRequestHandler::class);
        $response = $handler->handle($this->createRawRequest('{invalid json'));

        $this->assertEquals(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertEquals(-32700, $body['error']['code']);
    }

    private function createRequest(array $data): ServerRequestInterface
    {
        return $this->createRawRequest(json_encode($data));
    }

    private function createRawRequest(string $body): ServerRequestInterface
    {
        $factory = new ServerRequestFactory();

        return $factory->createServerRequest('POST', 'http://localhost/rpc')
            ->withBody((new \Laminas\Diactoros\StreamFactory())->createStream($body));
    }
}
