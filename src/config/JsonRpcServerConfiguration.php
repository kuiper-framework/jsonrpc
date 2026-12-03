<?php

declare(strict_types=1);

namespace kuiper\jsonrpc\config;

use kuiper\di\attribute\Configuration;
use kuiper\di\DefinitionConfiguration;
use kuiper\rpc\RpcServerConfiguration;
use kuiper\web\HttpMessageFactoryConfiguration;

/**
 * v0.8 的 JSON-RPC 服务端装配，v0.9 由 {@see RpcServerConfiguration} 取代
 * （迁移指南：配置类改为继承 RpcServerConfiguration，非 final 可继承）。
 *
 * 本类只保留类名兼容：服务注册（#[RpcService] / #[JsonRpcService] 扫描）、
 * codec（TARS / JSON-RPC 2.0）、RpcServer、HTTP/TCP 入口、路径分发
 * 全部定义由父类提供（kuiper/rpc 包经自动装配清单接入）。v0.8 的
 * `application.jsonrpc.server.*`、`application.server.ports` 双端口模型
 * 改为 `application.rpc.server.*` 与 `application.http.rpc_path` / `rpc_port`
 * （详见 kuiper v0.8 → v0.9 迁移说明）。
 *
 * getDefinitions() 返回空数组，避免与 RpcServerConfiguration 的自动装配
 * 重复注册同一批定义。
 */
#[Configuration(dependsOn: [HttpMessageFactoryConfiguration::class])]
class JsonRpcServerConfiguration extends RpcServerConfiguration implements DefinitionConfiguration
{
    public function getDefinitions(): array
    {
        return [];
    }
}
