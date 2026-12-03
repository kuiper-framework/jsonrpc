<?php

declare(strict_types=1);

namespace kuiper\rpc\fixtures;

use kuiper\jsonrpc\attribute\JsonRpcClient;

#[JsonRpcClient(service: 'kuiper.rpc.fixtures.UserService')]
interface UserService
{
    public function findUser(int $id): ?User;

    /**
     * @return User[]
     */
    public function findAllUser(?int &$total): array;

    public function saveUser(User $user): void;
}
