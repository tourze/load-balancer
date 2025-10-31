<?php

declare(strict_types=1);

namespace Tourze\LoadBalance;

use Tourze\LoadBalance\Exception\NoAvailableNodeException;

/**
 * 负载均衡器通用接口。
 *
 * 所有负载均衡策略都必须实现此接口。
 */
interface LoadBalancerInterface
{
    /**
     * 从一组节点中选择一个节点。
     *
     * @param Node[] $nodes 可供选择的节点数组
     * @return mixed 返回被选中节点的 `value`
     * @throws NoAvailableNodeException 如果节点列表为空，则抛出此异常
     */
    public function select(array $nodes): mixed;
}
