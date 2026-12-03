<?php

declare(strict_types=1);

namespace kuiper\jsonrpc\attribute;

use kuiper\rpc\attribute\RpcService;

/**
 * v0.8 的 JSON-RPC 服务端标注，v0.9 由 {@see RpcService} 取代。
 *
 * 保留为 RpcService 的子类：v0.9 的服务注册扫描使用 IS_INSTANCEOF，
 * 旧项目里 tars-generator 0.7 生成的 #[JsonRpcService] 接口无需重新生成。
 *
 * 构造参数顺序与 v0.8 保持一致（service, version），位置与具名传参均兼容。
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class JsonRpcService extends RpcService
{
    public function __construct(
        ?string $service = null,
        ?string $version = null,
    ) {
        parent::__construct(service: $service ?? '', version: $version ?? '');
    }
}
