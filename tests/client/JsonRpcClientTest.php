<?php

declare(strict_types=1);

namespace kuiper\jsonrpc\client;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use kuiper\jsonrpc\attribute\JsonRpcClient;
use kuiper\reflection\ReflectionDocBlockFactory;
use kuiper\rpc\client\DefaultRpcRequestHandler;
use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcExecutorFactory;
use kuiper\rpc\client\RpcRequestFactory;
use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\codec\HttpJsonRpcCodec;
use kuiper\rpc\fixtures\HelloService;
use kuiper\rpc\fixtures\User;
use kuiper\rpc\fixtures\UserService;
use kuiper\rpc\transporter\Endpoint;
use kuiper\rpc\transporter\GuzzleHttpTransporter;
use kuiper\serializer\Serializer;

class JsonRpcClientTest extends \kuiper\jsonrpc\TestCase
{
    private ?MockHandler $mockHandler = null;

    /**
     * @var array
     */
    private array $requests = [];

    private function createClient(string $clientInterface): object
    {
        $proxyGenerator = new ProxyGenerator();
        $generatedClass = $proxyGenerator->generate($clientInterface);
        $generatedClass->eval();
        $class = $generatedClass->getClassName();

        $this->mockHandler = new MockHandler();
        $this->requests = [];
        $history = Middleware::history($this->requests);
        $handlerStack = HandlerStack::create($this->mockHandler);
        $handlerStack->push($history);
        $client = new Client(['handler' => $handlerStack]);

        $reflectionDocBlockFactory = ReflectionDocBlockFactory::getInstance();
        $serializer = new Serializer();
        $transporter = new GuzzleHttpTransporter($client);
        $handler = new DefaultRpcRequestHandler($transporter, new CodecRegistry([new HttpJsonRpcCodec()]));
        $executorFactory = new RpcExecutorFactory(
            $handler,
            [],
            new RpcRequestFactory($serializer, Endpoint::fromString('http://127.0.0.1:8080/rpc')),
            $serializer,
            $reflectionDocBlockFactory
        );

        return new $class($executorFactory);
    }

    public function testProxyGeneratorAcceptsJsonRpcClientSubclass(): void
    {
        $reflection = new \ReflectionClass(HelloService::class);
        $attributes = $reflection->getAttributes(JsonRpcClient::class, \ReflectionAttribute::IS_INSTANCEOF);
        $this->assertCount(1, $attributes);
        $this->assertInstanceOf(JsonRpcClient::class, $attributes[0]->newInstance());
    }

    public function testSimple(): void
    {
        $proxy = $this->createClient(HelloService::class);
        $this->mockHandler->append(
            new \GuzzleHttp\Psr7\Response(200, [], json_encode([
                'jsonrpc' => '2.0',
                'id' => 1,
                'result' => ['hello world'],
            ]))
        );
        $result = $proxy->hello('world');
        $this->assertEquals('hello world', $result);
        $request = json_decode((string) $this->requests[0]['request']->getBody(), true);
        $this->assertEquals('kuiper.rpc.fixtures.HelloService.hello', $request['method']);
        // v0.9 的 HttpJsonRpcCodec 用 by-name 参数形式（严格 JSON-RPC 2.0 允许）
        $this->assertEquals(['name' => 'world'], $request['params']);
    }

    public function testNormalizer(): void
    {
        $proxy = $this->createClient(UserService::class);
        $user = new User(1, 'john');

        $this->mockHandler->append(
            new \GuzzleHttp\Psr7\Response(200, [], json_encode([
                'jsonrpc' => '2.0',
                'id' => 1,
                'result' => [$user],
            ])),
            new \GuzzleHttp\Psr7\Response(200, [], json_encode([
                'jsonrpc' => '2.0',
                'id' => 2,
                'result' => [[$user], 2],
            ])),
            new \GuzzleHttp\Psr7\Response(200, [], json_encode([
                'jsonrpc' => '2.0',
                'id' => 3,
                'result' => [null],
            ]))
        );

        /** @var UserService $proxy */
        $result = $proxy->findUser(1);
        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals(1, $result->getId());

        $request = json_decode((string) $this->requests[0]['request']->getBody(), true);
        $this->assertEquals('kuiper.rpc.fixtures.UserService.findUser', $request['method']);
        $this->assertEquals(['id' => 1], $request['params']);

        // out 参数：v0.9 代理通过 executeAll() 把引用参数回填给调用方
        $users = $proxy->findAllUser($total);
        $this->assertEquals(2, $total);
        $this->assertCount(1, $users);
        $this->assertInstanceOf(User::class, $users[0]);

        $proxy->saveUser(new User(2, 'mary'));
        $request = json_decode((string) $this->requests[2]['request']->getBody(), true);
        $this->assertEquals('kuiper.rpc.fixtures.UserService.saveUser', $request['method']);
        // out 参数不出现在请求参数里；DTO 参数为 by-name 形式
        $this->assertEquals(['user' => ['id' => 2, 'name' => 'mary']], $request['params']);
    }
}
