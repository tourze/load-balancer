<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Balancer;

use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\LoadBalancerInterface;

/**
 * 随机负载均衡策略。
 *
 * 从可用节点列表中随机选择一个节点。
 * 这是最简单的负载均衡算法，假设所有节点的处理能力相同。
 */
class RandomBalancer implements LoadBalancerInterface
{
    public function select(array $nodes): mixed
    {
        if ([] === $nodes) {
            throw new NoAvailableNodeException('Cannot select a node from an empty list.');
        }

        $key = array_rand($nodes);

        return $nodes[$key]->value;
    }
}
