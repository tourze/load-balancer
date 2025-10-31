<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\State;

/**
 * 基于 APCu 的状态提供者。
 *
 * 使用 APCu 扩展在单个服务器的多个 PHP 进程之间共享状态。
 * 性能非常高，适用于单机部署的 Web 应用（如 PHP-FPM）。
 *
 * @see https://www.php.net/manual/en/book.apcu.php
 */
class ApcuStateProvider implements StateProviderInterface
{
    private string $prefix;

    /**
     * @param string $prefix 用于 APCu 键的前缀，以避免与其他应用的键冲突
     */
    public function __construct(string $prefix = 'tourze_lb_')
    {
        if (!function_exists('apcu_fetch')) {
            throw new \RuntimeException('APCu extension is not installed or enabled.');
        }
        $this->prefix = $prefix;
    }

    public function getNodeState(string $balancerId, string $nodeKey, string $stateName): mixed
    {
        $key = $this->generateKey($balancerId, $nodeKey, $stateName);
        $value = apcu_fetch($key, $success);

        return $success ? $value : null;
    }

    private function generateKey(string $balancerId, string $nodeKey, string $stateName): string
    {
        return sprintf('%s%s_%s_%s', $this->prefix, $balancerId, $nodeKey, $stateName);
    }

    public function setNodeState(string $balancerId, string $nodeKey, string $stateName, mixed $value): void
    {
        $key = $this->generateKey($balancerId, $nodeKey, $stateName);
        apcu_store($key, $value);
    }

    public function incrementNodeState(string $balancerId, string $nodeKey, string $stateName, int $step = 1): int
    {
        $key = $this->generateKey($balancerId, $nodeKey, $stateName);
        if (!apcu_exists($key)) {
            apcu_store($key, 0);
        }

        return apcu_inc($key, $step);
    }

    public function decrementNodeState(string $balancerId, string $nodeKey, string $stateName, int $step = 1): int
    {
        $key = $this->generateKey($balancerId, $nodeKey, $stateName);
        if (!apcu_exists($key)) {
            apcu_store($key, 0);
        }
        $newValue = apcu_dec($key, $step);

        if ($newValue < 0) {
            apcu_store($key, 0);

            return 0;
        }

        return $newValue;
    }
}
