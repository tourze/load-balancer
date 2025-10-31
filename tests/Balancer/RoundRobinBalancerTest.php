<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests\Balancer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\LoadBalance\Balancer\RoundRobinBalancer;
use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\Node;
use Tourze\LoadBalance\State\InMemoryStateProvider;

/**
 * @internal
 */
#[CoversClass(RoundRobinBalancer::class)]
class RoundRobinBalancerTest extends TestCase
{
    public function testSelectFromEmptyList(): void
    {
        $this->expectException(NoAvailableNodeException::class);
        $balancer = new RoundRobinBalancer();
        $balancer->select([]);
    }

    public function testSelectFromSingleNode(): void
    {
        $balancer = new RoundRobinBalancer();
        $node = new Node('node1', 'value1');
        $this->assertEquals('value1', $balancer->select([$node]));
        $this->assertEquals('value1', $balancer->select([$node]));
    }

    public function testRoundRobinLogic(): void
    {
        $balancer = new RoundRobinBalancer();
        $nodes = [
            new Node('node1', 'value1'),
            new Node('node2', 'value2'),
            new Node('node3', 'value3'),
        ];

        $this->assertEquals('value1', $balancer->select($nodes));
        $this->assertEquals('value2', $balancer->select($nodes));
        $this->assertEquals('value3', $balancer->select($nodes));
        // Cycle back to the start
        $this->assertEquals('value1', $balancer->select($nodes));
        $this->assertEquals('value2', $balancer->select($nodes));
    }

    public function testRoundRobinWithSharedState(): void
    {
        $stateProvider = new InMemoryStateProvider();
        $balancer1 = new RoundRobinBalancer($stateProvider, 'shared_balancer');
        $balancer2 = new RoundRobinBalancer($stateProvider, 'shared_balancer');

        $nodes = [
            new Node('node1', 'value1'),
            new Node('node2', 'value2'),
        ];

        $this->assertEquals('value1', $balancer1->select($nodes));
        // balancer2 should continue from balancer1's state
        $this->assertEquals('value2', $balancer2->select($nodes));
        // balancer1 should continue from balancer2's state
        $this->assertEquals('value1', $balancer1->select($nodes));
    }
}
