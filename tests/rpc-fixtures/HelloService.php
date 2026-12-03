<?php

declare(strict_types=1);

namespace kuiper\rpc\fixtures;

use kuiper\jsonrpc\attribute\JsonRpcClient;

/**
 * jsonrpc 测试用的客户端接口 fixture：v0.8 风格的 #[JsonRpcClient]
 * （RpcClient 兼容子类）在 v0.9 应被 IS_INSTANCEOF 识别。
 */
#[JsonRpcClient(service: 'kuiper.rpc.fixtures.HelloService')]
interface HelloService
{
    public function hello(string $name): string;
}
