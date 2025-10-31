<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Balancer;

use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\LoadBalancerInterface;

/**
 * IP 哈希负载均衡策略。
 *
 * 根据客户端的 IP 地址计算哈希值，然后通过哈希值将请求固定分配给某个节点。
 * 这种策略可以确保来自同一 IP 的请求始终由同一台服务器处理，从而实现会话保持。
 */
readonly class IpHashBalancer implements LoadBalancerInterface
{
    /**
     * @param string $ip 用于计算哈希的客户端 IP 地址
     */
    public function __construct(private string $ip)
    {
    }

    public function select(array $nodes): mixed
    {
        if ([] === $nodes) {
            throw new NoAvailableNodeException('Cannot select a node from an empty list.');
        }

        $count = count($nodes);
        // 使用 crc32 作为一个快速且分布良好的非加密哈希算法。
        $hash = crc32($this->ip);
        $index = abs($hash) % $count;

        return $nodes[$index]->value;
    }
}
