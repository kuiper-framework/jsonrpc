<?php

declare(strict_types=1);

namespace kuiper\jsonrpc\client;

use kuiper\jsonrpc\attribute\JsonRpcClient;
use kuiper\jsonrpc\config\JsonRpcClientConfiguration;
use kuiper\jsonrpc\fixtures\service\CalculatorService;
use kuiper\jsonrpc\fixtures\service\CalculatorServiceImpl;
use kuiper\rpc\RpcClientConfiguration;
use kuiper\serializer\SerializerConfiguration;

/**
 * 验证 v0.9 装配路径：#[JsonRpcClient]（RpcClient 的 v0.8 兼容子类）标注的
 * 接口经 JsonRpcClientConfiguration（shim，空定义）+ RpcClientConfiguration
 * 装配后，容器可直接解析出代理实例。
 *
 * 请求收发行为由 JsonRpcClientTest（手工组装可 mock 的执行链）覆盖。
 */
class JsonRpcClientFactoryTest extends \kuiper\jsonrpc\TestCase
{
    public function testClientProxyIsRegisteredByAttributeScan(): void
    {
        $container = $this->createContainer([
            'application' => [
                'rpc' => [
                    'default' => [
                        'host' => '127.0.0.1',
                        'port' => 8080,
                        'path' => '/rpc',
                    ],
                ],
            ],
        ], new SerializerConfiguration(), new RpcClientConfiguration(), new JsonRpcClientConfiguration());

        $proxy = $container->get(CalculatorService::class);
        $this->assertInstanceOf(CalculatorService::class, $proxy);
        // 代理类与接口同名（不同命名空间），由 ProxyGenerator 生成
        $this->assertNotSame(CalculatorService::class, get_class($proxy));

        // 兼容属性：v0.8 的 JsonRpcClient 能被 IS_INSTANCEOF 识别出 RpcClient 语义
        $attributes = (new \ReflectionClass(CalculatorService::class))
            ->getAttributes(JsonRpcClient::class, \ReflectionAttribute::IS_INSTANCEOF);
        $this->assertCount(1, $attributes);

        // 服务端实现同样被扫描为组件（CalculatorServiceImpl 的 #[JsonRpcService]）
        $this->assertTrue($container->has(CalculatorServiceImpl::class));
    }
}
