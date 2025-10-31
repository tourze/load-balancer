<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Balancer;

use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\LoadBalancerInterface;
use Tourze\LoadBalance\State\InMemoryStateProvider;
use Tourze\LoadBalance\State\StateProviderInterface;

/**
 * 平滑加权轮询负载均衡策略。
 *
 * 这是 Nginx 使用的著名算法，旨在提供一个平滑的、无突发的请求分发。
 * 即使节点的权重差异很大，它也能避免在短时间内将大量请求集中发送到高权重的节点。
 *
 * 算法：
 * 1. 每个节点维持两个权重：`weight` (固定权重) 和 `current_weight` (动态的当前权重，初始为0)。
 * 2. 每次选择时，遍历所有节点，将每个节点的 `current_weight` 增加其 `weight`。
 * 3. 找到 `current_weight` 最大的节点，它就是本次被选中的节点。
 * 4. 将被选中节点的 `current_weight` 减去所有节点 `weight` 的总和。
 * 5. 重复此过程。
 */
class SmoothWeightedRoundRobinBalancer implements LoadBalancerInterface
{
    private const STATE_CURRENT_WEIGHT = 'currentWeight';

    private readonly string $balancerId;

    public function __construct(
        private readonly StateProviderInterface $stateProvider = new InMemoryStateProvider(),
        ?string $balancerId = null,
    ) {
        $this->balancerId = $balancerId ?? spl_object_hash($this);
    }

    /**
     * {@inheritDoc}
     */
    public function select(array $nodes): mixed
    {
        if ([] === $nodes) {
            throw new NoAvailableNodeException('Cannot select a node from an empty list.');
        }

        $totalWeight = 0;
        $bestNode = null;
        $maxCurrentWeight = null;

        foreach ($nodes as $node) {
            if ($node->weight <= 0) {
                continue;
            }

            $totalWeight += $node->weight;
            $currentWeight = (int) $this->stateProvider->getNodeState($this->balancerId, $node->key, self::STATE_CURRENT_WEIGHT);
            $newCurrentWeight = $currentWeight + $node->weight;
            $this->stateProvider->setNodeState($this->balancerId, $node->key, self::STATE_CURRENT_WEIGHT, $newCurrentWeight);

            if (null === $maxCurrentWeight || $newCurrentWeight > $maxCurrentWeight) {
                $maxCurrentWeight = $newCurrentWeight;
                $bestNode = $node;
            }
        }

        if (null === $bestNode) {
            // This can happen if all nodes have a weight of 0. Fallback to random.
            return $nodes[array_rand($nodes)]->value;
        }

        $currentBestWeight = (int) $this->stateProvider->getNodeState($this->balancerId, $bestNode->key, self::STATE_CURRENT_WEIGHT);
        $this->stateProvider->setNodeState($this->balancerId, $bestNode->key, self::STATE_CURRENT_WEIGHT, $currentBestWeight - $totalWeight);

        return $bestNode->value;
    }
}
