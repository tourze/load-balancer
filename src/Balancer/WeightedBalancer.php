<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Balancer;

use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\LoadBalancerInterface;
use Tourze\LoadBalance\Node;

/**
 * 加权随机负载均衡策略。
 *
 * 根据节点的权重进行随机选择。节点的权重越高，被选中的概率就越大。
 * 算法：
 * 1. 计算所有节点的总权重。
 * 2. 在 1 到总权重之间生成一个随机数。
 * 3. 遍历节点，累加它们的权重，直到累加值大于或等于随机数，此时的节点即为选中节点。
 */
class WeightedBalancer implements LoadBalancerInterface
{
    /**
     * {@inheritDoc}
     */
    public function select(array $nodes): mixed
    {
        if ([] === $nodes) {
            throw new NoAvailableNodeException('Cannot select a node from an empty list.');
        }

        $totalWeight = array_sum(array_map(static fn (Node $node) => $node->weight, $nodes));

        // 如果所有权重都为0，则退化为纯随机模式
        if ($totalWeight <= 0) {
            $key = array_rand($nodes);

            return $nodes[$key]->value;
        }

        $randomWeight = mt_rand(1, $totalWeight);
        $currentWeight = 0;

        foreach ($nodes as $node) {
            $currentWeight += $node->weight;
            if ($randomWeight <= $currentWeight) {
                return $node->value;
            }
        }

        // 此处理论上不可达，但作为健壮性保障返回最后一个节点
        return $nodes[array_key_last($nodes)]->value;
    }
}
