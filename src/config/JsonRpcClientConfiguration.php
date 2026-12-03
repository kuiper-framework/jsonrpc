<?php

declare(strict_types=1);

namespace kuiper\jsonrpc\config;

use kuiper\di\attribute\Configuration;
use kuiper\di\DefinitionConfiguration;
use kuiper\reflection\ReflectionConfiguration;
use kuiper\rpc\RpcClientConfiguration;
use kuiper\serializer\SerializerConfiguration;

/**
 * v0.8 的 JSON-RPC 客户端装配，v0.9 由 {@see RpcClientConfiguration} 取代
 * （迁移指南：配置类改为继承 RpcClientConfiguration / RpcServerConfiguration）。
 *
 * 本类只保留类名兼容：客户端代理、endpoint / 环境变量解析、codec 选择等
 * 全部定义由父类提供（kuiper/rpc 包经自动装配清单接入）。因此 v0.8 的
 * `application.jsonrpc.client.*` 配置键不再生效，改用 `application.rpc.*`
 * （详见 kuiper v0.8 → v0.9 迁移说明）。
 *
 * getDefinitions() 返回空数组，避免与 RpcClientConfiguration 的自动装配
 * 重复注册同一批定义。
 */
#[Configuration(dependsOn: [
    SerializerConfiguration::class,
    ReflectionConfiguration::class,
])]
class JsonRpcClientConfiguration extends RpcClientConfiguration implements DefinitionConfiguration
{
    public function getDefinitions(): array
    {
        return [];
    }
}
