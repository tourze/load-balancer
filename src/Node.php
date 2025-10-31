<?php

declare(strict_types=1);

namespace Tourze\LoadBalance;

/**
 * 代表一个可被选择的节点。
 *
 * 这是一个简单的值对象，用于封装负载均衡器中的一个节点，
 * 包含节点的唯一标识、实际值以及权重。
 */
readonly class Node
{
    /**
     * @param string $key 节点的唯一标识，用于状态跟踪和识别
     * @param mixed $value 节点的实际值，例如 IP 地址、主机名或一个服务对象
     * @param int $weight 节点的权重，用于加权策略。数值越大，被选中的概率越高。必须为非负整数。
     */
    public function __construct(
        public string $key,
        public mixed $value,
        public int $weight = 1,
    ) {
        if ($this->weight < 0) {
            throw new \InvalidArgumentException('Node weight must be a non-negative integer.');
        }
    }
}
