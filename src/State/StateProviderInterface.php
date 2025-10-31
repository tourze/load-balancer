<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\State;

/**
 * 为有状态的负载均衡策略提供状态存储的抽象接口。
 *
 * 这允许将状态存储机制（如内存、APCu、Redis）与均衡器逻辑分离。
 */
interface StateProviderInterface
{
    /**
     * 获取一个节点的状态值。
     *
     * @param string $balancerId 负载均衡器的唯一ID，用于隔离状态
     * @param string $nodeKey 节点的唯一KEY
     * @param string $stateName 状态名称 (例如 'currentIndex', 'connections')
     * @return mixed 返回存储的状态值，如果不存在则返回 null
     */
    public function getNodeState(string $balancerId, string $nodeKey, string $stateName): mixed;

    /**
     * 设置一个节点的状态值。
     *
     * @param string $balancerId 负载均衡器的唯一ID
     * @param string $nodeKey 节点的唯一KEY
     * @param string $stateName 状态名称
     * @param mixed $value 要存储的值
     */
    public function setNodeState(string $balancerId, string $nodeKey, string $stateName, mixed $value): void;

    /**
     * 原子性地增加一个状态值。
     * 对于实现如“最少连接数”等策略至关重要。
     *
     * @param string $balancerId 负载均衡器的唯一ID
     * @param string $nodeKey 节点的唯一KEY
     * @param string $stateName 状态名称
     * @param int $step 增加的步长，默认为 1
     * @return int 返回增加后的新值
     */
    public function incrementNodeState(string $balancerId, string $nodeKey, string $stateName, int $step = 1): int;

    /**
     * 原子性地减少一个状态值。
     *
     * @param string $balancerId 负载均衡器的唯一ID
     * @param string $nodeKey 节点的唯一KEY
     * @param string $stateName 状态名称
     * @param int $step 减少的步长，默认为 1
     * @return int 返回减少后的新值
     */
    public function decrementNodeState(string $balancerId, string $nodeKey, string $stateName, int $step = 1): int;
}
