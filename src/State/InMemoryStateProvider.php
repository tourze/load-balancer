<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\State;

/**
 * 一个基于内存的状态提供者实现。
 *
 * 此实现将状态存储在 PHP 进程的内存中。
 * 它适用于单个、生命周期较短的脚本，或作为开发和测试的默认选项。
 * 注意：状态在进程结束后会丢失，无法跨进程或跨服务器共享。
 */
class InMemoryStateProvider implements StateProviderInterface
{
    /**
     * @var array<string, array<string, array<string, mixed>>>
     */
    private array $storage = [];

    public function getNodeState(string $balancerId, string $nodeKey, string $stateName): mixed
    {
        return $this->storage[$balancerId][$nodeKey][$stateName] ?? null;
    }

    public function setNodeState(string $balancerId, string $nodeKey, string $stateName, mixed $value): void
    {
        $this->storage[$balancerId][$nodeKey][$stateName] = $value;
    }

    public function incrementNodeState(string $balancerId, string $nodeKey, string $stateName, int $step = 1): int
    {
        $current = (int) ($this->storage[$balancerId][$nodeKey][$stateName] ?? 0);
        $newValue = $current + $step;
        $this->storage[$balancerId][$nodeKey][$stateName] = $newValue;

        return $newValue;
    }

    public function decrementNodeState(string $balancerId, string $nodeKey, string $stateName, int $step = 1): int
    {
        $current = (int) ($this->storage[$balancerId][$nodeKey][$stateName] ?? 0);
        $newValue = max(0, $current - $step); // 确保计数器不会变为负数
        $this->storage[$balancerId][$nodeKey][$stateName] = $newValue;

        return $newValue;
    }
}
