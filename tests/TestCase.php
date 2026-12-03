<?php

declare(strict_types=1);

namespace kuiper\jsonrpc;

use Composer\Autoload\ClassLoader;
use kuiper\di\ContainerBuilder;
use kuiper\di\DefinitionConfiguration;
use kuiper\event\EventConfiguration;
use kuiper\helper\Config;
use kuiper\helper\ConfigInterface;
use kuiper\logger\LoggerConfiguration;
use kuiper\reflection\ReflectionConfiguration;
use kuiper\resilience\ResilienceConfiguration;
use kuiper\serializer\SerializerConfiguration;
use kuiper\web\HttpMessageFactoryConfiguration;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;
use Psr\Container\ContainerInterface;

abstract class TestCase extends PhpUnitTestCase
{
    protected ?ContainerInterface $container = null;

    protected function createContainer(
        array|ConfigInterface $config = [],
        ?DefinitionConfiguration ...$configurations
    ): ContainerInterface {
        $classLoader = require __DIR__.'/../vendor/autoload.php';
        $classLoader->register(true);
        if (is_array($config)) {
            $config = Config::create($config);
        }
        $builder = new ContainerBuilder($classLoader, $config);
        $builder->addConfiguration(new EventConfiguration());
        $builder->addConfiguration(new ReflectionConfiguration());
        $builder->addConfiguration(new LoggerConfiguration());
        $builder->addConfiguration(new ResilienceConfiguration());
        $builder->addConfiguration(new SerializerConfiguration());
        $builder->addConfiguration(new HttpMessageFactoryConfiguration());
        foreach ($configurations as $configuration) {
            $builder->addConfiguration($configuration);
        }
        $builder->componentScan([__NAMESPACE__.'\\fixtures']);

        return $builder->build();
    }

    protected function getContainer(): ContainerInterface
    {
        if (!$this->container) {
            throw new \BadMethodCallException('call createContainer first');
        }

        return $this->container;
    }
}
