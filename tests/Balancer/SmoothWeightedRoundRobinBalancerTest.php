<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests\Balancer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\LoadBalance\Balancer\SmoothWeightedRoundRobinBalancer;
use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\Node;

/**
 * @internal
 */
#[CoversClass(SmoothWeightedRoundRobinBalancer::class)]
class SmoothWeightedRoundRobinBalancerTest extends TestCase
{
    public function testSelectFromEmptyList(): void
    {
        $this->expectException(NoAvailableNodeException::class);
        $balancer = new SmoothWeightedRoundRobinBalancer();
        $balancer->select([]);
    }

    public function testSelectWithZeroWeights(): void
    {
        $balancer = new SmoothWeightedRoundRobinBalancer();
        $nodes = [
            new Node('node1', 'value1', 0),
            new Node('node2', 'value2', 0),
        ];
        // Should fall back to random
        $selected = $balancer->select($nodes);
        $this->assertContains($selected, ['value1', 'value2']);
    }

    /**
     * 此测试验证算法产生的确切序列。
     * 对于节点 A(5), B(1), C(1)，在7次选择中的序列应该是：
     * A, A, B, A, C, A, A
     */
    public function testDeterministicSequence(): void
    {
        $balancer = new SmoothWeightedRoundRobinBalancer();
        $nodes = [
            new Node('A', 'A', 5),
            new Node('B', 'B', 1),
            new Node('C', 'C', 1),
        ];

        $expectedSequence = ['A', 'A', 'B', 'A', 'C', 'A', 'A'];
        $actualSequence = [];

        for ($i = 0; $i < 7; ++$i) {
            $actualSequence[] = $balancer->select($nodes);
        }

        $this->assertEquals($expectedSequence, $actualSequence);
    }

    /**
     * Test with another set of weights: A(4), B(2), C(1) -> total 7
     * Expected sequence: A, B, A, C, A, B, A
     */
    public function testAnotherDeterministicSequence(): void
    {
        $balancer = new SmoothWeightedRoundRobinBalancer();
        $nodes = [
            new Node('A', 'A', 4),
            new Node('B', 'B', 2),
            new Node('C', 'C', 1),
        ];

        $expectedSequence = ['A', 'B', 'A', 'C', 'A', 'B', 'A'];
        $actualSequence = [];

        for ($i = 0; $i < 7; ++$i) {
            $actualSequence[] = $balancer->select($nodes);
        }

        $this->assertEquals($expectedSequence, $actualSequence);
    }
}
