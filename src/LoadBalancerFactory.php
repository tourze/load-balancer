<?php

declare(strict_types=1);

namespace Tourze\LoadBalance;

use Tourze\LoadBalance\Balancer\IpHashBalancer;
use Tourze\LoadBalance\Balancer\LeastConnectionsBalancer;
use Tourze\LoadBalance\Balancer\RandomBalancer;
use Tourze\LoadBalance\Balancer\RoundRobinBalancer;
use Tourze\LoadBalance\Balancer\SmoothWeightedRoundRobinBalancer;
use Tourze\LoadBalance\Balancer\WeightedBalancer;
use Tourze\LoadBalance\State\InMemoryStateProvider;
use Tourze\LoadBalance\State\StateProviderInterface;

/**
 * 负载均衡器工厂。
 *
 * 提供一组静态方法，用于方便地创建各种负载均衡器实例。
 */
class LoadBalancerFactory
{
    /**
     * 创建一个随机负载均衡器。
     */
    public static function createRandom(): RandomBalancer
    {
        return new RandomBalancer();
    }

    /**
     * 创建一个轮询负载均衡器。
     *
     * @param StateProviderInterface|null $stateProvider 状态提供者，如果为 null，则使用默认的内存提供者
     * @param string|null $balancerId 均衡器ID，用于在共享状态提供者时隔离状态
     */
    public static function createRoundRobin(?StateProviderInterface $stateProvider = null, ?string $balancerId = null): RoundRobinBalancer
    {
        return new RoundRobinBalancer($stateProvider ?? new InMemoryStateProvider(), $balancerId);
    }

    /**
     * 创建一个加权随机负载均衡器。
     */
    public static function createWeighted(): WeightedBalancer
    {
        return new WeightedBalancer();
    }

    /**
     * 创建一个 IP 哈希负载均衡器。
     *
     * @param string $ip 客户端 IP 地址
     */
    public static function createIpHash(string $ip): IpHashBalancer
    {
        return new IpHashBalancer($ip);
    }

    /**
     * 创建一个最少连接数负载均衡器。
     *
     * @param StateProviderInterface|null $stateProvider 状态提供者，如果为 null，则使用默认的内存提供者
     * @param string|null $balancerId 均衡器ID，用于在共享状态提供者时隔离状态
     */
    public static function createLeastConnections(?StateProviderInterface $stateProvider = null, ?string $balancerId = null): LeastConnectionsBalancer
    {
        return new LeastConnectionsBalancer($stateProvider ?? new InMemoryStateProvider(), $balancerId);
    }

    /**
     * 创建一个平滑加权轮询负载均衡器。
     *
     * @param StateProviderInterface|null $stateProvider 状态提供者，如果为 null，则使用默认的内存提供者
     * @param string|null $balancerId 均衡器ID，用于在共享状态提供者时隔离状态
     */
    public static function createSmoothWeightedRoundRobin(?StateProviderInterface $stateProvider = null, ?string $balancerId = null): SmoothWeightedRoundRobinBalancer
    {
        return new SmoothWeightedRoundRobinBalancer($stateProvider ?? new InMemoryStateProvider(), $balancerId);
    }
}
