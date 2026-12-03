# Kuiper JsonRPC

[文档](../docs/rpc.md)

## v0.9 线（RC 期）安装要求

本分支适配 kuiper 0.9 线，依赖 `kuiper/rpc ^0.9.4@RC`。**RC 期间消费方
（应用 root composer.json）必须设置 `"minimum-stability": "rc"`**，否则：

- `@RC` stability flag 只对 root 的**直接依赖**生效，传递依赖只被 `^0.9`
  约束解析，composer 会偏好 stable 的 `v0.9.3`，造成依赖树
  `v0.9.4-RC` / `v0.9.3 stable` 混装（kuiper 0.9.4 相对 0.9.3 有多处
  接口收紧，混装即踩坑）；
- `prefer-stable: true` 会重新偏好 0.9.3 stable，RC 期应**移除**。

正确形态：

```json
{
    "require": {
        "kuiper/jsonrpc": "^0.9.4@RC"
    },
    "minimum-stability": "rc"
}
```

两步走：kuiper `v0.9.4` **stable 发布后**，把 `minimum-stability` 收紧回
`stable`（可恢复 `prefer-stable`）、约束抬到 `^0.9.4`，然后 `composer update`。
仅依赖 dev 分支包（如 `winwin/support v0.9.x-dev`）的项目，对该包单独加
`@dev` flag（如 `"winwin/support": "^0.9@dev"`），不要放宽全局稳定性。

本库自身的 `composer.json` 也未设 `prefer-stable`（root 视角下 RC 才能解析）；
`config.allow-plugins.symfony/runtime` 已声明（kuiper 0.9 运行时需要）。
