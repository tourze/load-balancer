<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Balancer;

use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\LoadBalancerInterface;
use Tourze\LoadBalance\State\InMemoryStateProvider;
use Tourze\LoadBalance\State\StateProviderInterface;

/**
 * 轮询负载均衡策略。
 *
 * 按顺序逐个选择节点，到达列表末尾后从头开始。
 * 这是一种有状态的策略，需要使用 StateProvider 来跟踪当前轮询的位置。
 */
class RoundRobinBalancer implements LoadBalancerInterface
{
    private const STATE_CURRENT_INDEX = 'currentIndex';

    private readonly string $balancerId;

    /**
     * @param StateProviderInterface $stateProvider 用于存储当前轮询索引的状态提供者
     * @param string|null $balancerId 负载均衡器的唯一ID，用于隔离状态。如果为null，将自动生成一个。
     */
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

        // 获取当前索引，如果不存在则从 0 开始
        $currentIndex = (int) $this->stateProvider->getNodeState($this->balancerId, 'balancer', self::STATE_CURRENT_INDEX);

        // 如果索引超出范围，重置为 0
        if ($currentIndex >= count($nodes)) {
            $currentIndex = 0;
        }

        $selectedNode = $nodes[$currentIndex];

        // 更新下一个索引
        $this->stateProvider->setNodeState($this->balancerId, 'balancer', self::STATE_CURRENT_INDEX, $currentIndex + 1);

        return $selectedNode->value;
    }
}
