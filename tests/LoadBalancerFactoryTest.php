<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\LoadBalance\Balancer\IpHashBalancer;
use Tourze\LoadBalance\Balancer\LeastConnectionsBalancer;
use Tourze\LoadBalance\Balancer\RandomBalancer;
use Tourze\LoadBalance\Balancer\RoundRobinBalancer;
use Tourze\LoadBalance\Balancer\SmoothWeightedRoundRobinBalancer;
use Tourze\LoadBalance\Balancer\WeightedBalancer;
use Tourze\LoadBalance\LoadBalancerFactory;

/**
 * @internal
 */
#[CoversClass(LoadBalancerFactory::class)]
class LoadBalancerFactoryTest extends TestCase
{
    public function testCreateRandom(): void
    {
        $balancer = LoadBalancerFactory::createRandom();
        $this->assertInstanceOf(RandomBalancer::class, $balancer);
    }

    public function testCreateRoundRobin(): void
    {
        $balancer = LoadBalancerFactory::createRoundRobin();
        $this->assertInstanceOf(RoundRobinBalancer::class, $balancer);
    }

    public function testCreateWeighted(): void
    {
        $balancer = LoadBalancerFactory::createWeighted();
        $this->assertInstanceOf(WeightedBalancer::class, $balancer);
    }

    public function testCreateIpHash(): void
    {
        $balancer = LoadBalancerFactory::createIpHash('127.0.0.1');
        $this->assertInstanceOf(IpHashBalancer::class, $balancer);
    }

    public function testCreateLeastConnections(): void
    {
        $balancer = LoadBalancerFactory::createLeastConnections();
        $this->assertInstanceOf(LeastConnectionsBalancer::class, $balancer);
    }

    public function testCreateSmoothWeightedRoundRobin(): void
    {
        $balancer = LoadBalancerFactory::createSmoothWeightedRoundRobin();
        $this->assertInstanceOf(SmoothWeightedRoundRobinBalancer::class, $balancer);
    }
}
