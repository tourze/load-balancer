<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\State;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Cache\InvalidArgumentException;

/**
 * 基于 PSR-6 缓存的状态提供者。
 *
 * 允许使用任何兼容 PSR-6 的缓存系统（如 Redis, Memcached, 文件缓存）来存储状态。
 * 这是在分布式环境中实现跨服务器状态共享的推荐方法。
 *
 * 注意：PSR-6 本身不提供原子性的增减操作。此实现通过 get-set 模式模拟，
 * 在极高并发下可能存在理论上的竞争条件。对于绝大多数场景，这是可接受的。
 * 如需严格的原子性，请考虑使用带有锁机制的缓存方案。
 */
class CacheStateProvider implements StateProviderInterface
{
    private string $prefix;

    /**
     * @param CacheItemPoolInterface $cache 兼容 PSR-6 的缓存池实例
     * @param string $prefix 缓存键前缀，用于避免冲突
     */
    public function __construct(
        private readonly CacheItemPoolInterface $cache,
        string $prefix = 'tourze_lb_',
    ) {
        $this->prefix = $prefix;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function getNodeState(string $balancerId, string $nodeKey, string $stateName): mixed
    {
        $key = $this->generateKey($balancerId, $nodeKey, $stateName);
        $item = $this->cache->getItem($key);

        return $item->isHit() ? $item->get() : null;
    }

    private function generateKey(string $balancerId, string $nodeKey, string $stateName): string
    {
        // PSR-6 compliant keys can only contain: A-Z a-z 0-9 _ . {} () / \ @ :
        // To be safe, we sanitize the inputs.
        $sanitizedId = preg_replace('/[^A-Za-z0-9_.]/', '_', $balancerId);
        $sanitizedNodeKey = preg_replace('/[^A-Za-z0-9_.]/', '_', $nodeKey);
        $sanitizedStateName = preg_replace('/[^A-Za-z0-9_.]/', '_', $stateName);

        return "{$this->prefix}{$sanitizedId}_{$sanitizedNodeKey}_{$sanitizedStateName}";
    }

    /**
     * @throws InvalidArgumentException
     */
    public function setNodeState(string $balancerId, string $nodeKey, string $stateName, mixed $value): void
    {
        $key = $this->generateKey($balancerId, $nodeKey, $stateName);
        $item = $this->cache->getItem($key);
        $item->set($value);
        $this->cache->save($item);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function incrementNodeState(string $balancerId, string $nodeKey, string $stateName, int $step = 1): int
    {
        $key = $this->generateKey($balancerId, $nodeKey, $stateName);
        $item = $this->cache->getItem($key);
        $currentValue = (int) ($item->isHit() ? $item->get() : 0);
        $newValue = $currentValue + $step;
        $item->set($newValue);
        $this->cache->save($item);

        return $newValue;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function decrementNodeState(string $balancerId, string $nodeKey, string $stateName, int $step = 1): int
    {
        $key = $this->generateKey($balancerId, $nodeKey, $stateName);
        $item = $this->cache->getItem($key);
        $currentValue = (int) ($item->isHit() ? $item->get() : 0);
        $newValue = max(0, $currentValue - $step);
        $item->set($newValue);
        $this->cache->save($item);

        return $newValue;
    }
}
