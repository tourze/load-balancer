<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Balancer;

use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\LoadBalancerInterface;
use Tourze\LoadBalance\Node;
use Tourze\LoadBalance\State\InMemoryStateProvider;
use Tourze\LoadBalance\State\StateProviderInterface;

/**
 * 最少连接数负载均衡策略。
 *
 * 此策略会选择当前活动连接数最少的节点。
 * 这是一种有状态的、动态的策略，适用于需要根据节点的实时负载进行调整的场景。
 *
 * 注意：此均衡器是被动的。外部应用逻辑必须在连接建立和断开时，
 * 调用 `incrementConnection()` 和 `decrementConnection()` 方法来更新节点的连接计数。
 */
class LeastConnectionsBalancer implements LoadBalancerInterface
{
    private const STATE_CONNECTIONS = 'connections';

    private readonly string $balancerId;

    public function __construct(
        private readonly StateProviderInterface $stateProvider = new InMemoryStateProvider(),
        ?string $balancerId = null,
    ) {
        $this->balancerId = $balancerId ?? spl_object_hash($this);
    }

    public function select(array $nodes): mixed
    {
        if ([] === $nodes) {
            throw new NoAvailableNodeException('Cannot select a node from an empty list.');
        }

        $minConnections = -1;
        $leastConnectedNodes = [];

        foreach ($nodes as $node) {
            $connections = (int) $this->stateProvider->getNodeState($this->balancerId, $node->key, self::STATE_CONNECTIONS);

            if (-1 === $minConnections || $connections < $minConnections) {
                $minConnections = $connections;
                $leastConnectedNodes = [$node];
            } elseif ($connections === $minConnections) {
                $leastConnectedNodes[] = $node;
            }
        }

        // 如果有多个节点的连接数同为最少，则在它们之间随机选择一个
        if (count($leastConnectedNodes) > 1) {
            $key = array_rand($leastConnectedNodes);

            return $leastConnectedNodes[$key]->value;
        }

        return $leastConnectedNodes[0]->value;
    }

    /**
     * 增加一个节点的连接计数。
     *
     * @param Node $node 要增加计数的节点
     */
    public function incrementConnection(Node $node): void
    {
        $this->stateProvider->incrementNodeState($this->balancerId, $node->key, self::STATE_CONNECTIONS);
    }

    /**
     * 减少一个节点的连接计数。
     *
     * @param Node $node 要减少计数的节点
     */
    public function decrementConnection(Node $node): void
    {
        $this->stateProvider->decrementNodeState($this->balancerId, $node->key, self::STATE_CONNECTIONS);
    }
}
