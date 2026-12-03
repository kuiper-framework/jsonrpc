<?php

declare(strict_types=1);

namespace kuiper\jsonrpc\server;

use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\codec\HttpJsonRpcCodec;
use kuiper\rpc\fixtures\User;
use kuiper\rpc\fixtures\UserService;
use kuiper\rpc\message\ServiceLocatorImpl;
use kuiper\rpc\server\DefaultRpcServerResponseFactory;
use kuiper\rpc\server\InMemoryServiceRegistry;
use kuiper\rpc\server\RpcArgumentResolver;
use kuiper\rpc\server\RpcServer;
use kuiper\rpc\server\RpcServerRpcRequestHandler;
use kuiper\rpc\transporter\message\HttpTransportRequest;
use kuiper\serializer\Serializer;
use kuiper\reflection\ReflectionDocBlockFactory;
use Mockery as m;
use PHPUnit\Framework\TestCase;

/**
 * v0.9 服务端编排：TransportRequest → RpcServer（codec 解码 →
 * RpcServerRpcRequestHandler 调用服务 → codec 编码）→ TransportResponse。
 */
class ServerRequestHandlerTest extends TestCase
{
    public function testHandleFindUser(): void
    {
        $user = new User(1, 'john');

        $userService = m::mock(UserService::class);
        $userService->shouldReceive('findUser')
            ->with(1)
            ->andReturn($user);
        $userService->shouldReceive('saveUser')
            ->with(m::on(function (User $savedUser): bool {
                return 2 === $savedUser->getId() && 'mary' === $savedUser->getName();
            }));

        $rpcServer = $this->createRpcServer($userService);

        $response = $rpcServer->handle(new HttpTransportRequest(
            'http://localhost/rpc',
            'POST',
            json_encode([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'kuiper.rpc.fixtures.UserService.findUser',
                'params' => [1],
            ]),
            ['Content-Type' => 'application/json']
        ));
        $this->assertEquals(
            [
                'jsonrpc' => '2.0',
                'id' => 1,
                'result' => [['id' => 1, 'name' => 'john']],
            ],
            json_decode($response->getContent(), true)
        );
    }

    public function testHandleSaveUserDeserializesDto(): void
    {
        $savedUser = null;
        $userService = m::mock(UserService::class);
        $userService->shouldReceive('saveUser')
            ->with(m::capture($savedUser));

        $rpcServer = $this->createRpcServer($userService);
        $rpcServer->handle(new HttpTransportRequest(
            'http://localhost/rpc',
            'POST',
            json_encode([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'kuiper.rpc.fixtures.UserService.saveUser',
                'params' => [['id' => 2, 'name' => 'mary']],
            ]),
            ['Content-Type' => 'application/json']
        ));
        $this->assertNotNull($savedUser);
        $this->assertInstanceOf(User::class, $savedUser);
        $this->assertEquals(2, $savedUser->getId());
        $this->assertEquals('mary', $savedUser->getName());
    }

    public function testUnknownMethodReturnsError(): void
    {
        $userService = m::mock(UserService::class);
        $userService->shouldNotReceive('findUser');

        $rpcServer = $this->createRpcServer($userService);
        $response = $rpcServer->handle(new HttpTransportRequest(
            'http://localhost/rpc',
            'POST',
            json_encode([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'kuiper.rpc.fixtures.UserService.missing',
                'params' => [],
            ]),
            ['Content-Type' => 'application/json']
        ));
        $body = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('error', $body);
    }

    private function createRpcServer(object $service): RpcServer
    {
        $registry = new InMemoryServiceRegistry();
        $registry->registerService(
            new ServiceLocatorImpl('kuiper.rpc.fixtures.UserService', '', '1.0'),
            $service
        );
        $reflectionDocBlockFactory = ReflectionDocBlockFactory::getInstance();
        $normalizer = new Serializer();

        $handler = new RpcServerRpcRequestHandler(
            $registry,
            new DefaultRpcServerResponseFactory(),
            null,
            new RpcArgumentResolver($normalizer, $reflectionDocBlockFactory)
        );

        return new RpcServer(new CodecRegistry([new HttpJsonRpcCodec()]), $handler);
    }
}
