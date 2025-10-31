<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests\Balancer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\LoadBalance\Balancer\LeastConnectionsBalancer;
use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\Node;

/**
 * @internal
 */
#[CoversClass(LeastConnectionsBalancer::class)]
class LeastConnectionsBalancerTest extends TestCase
{
    public function testSelectFromEmptyList(): void
    {
        $this->expectException(NoAvailableNodeException::class);
        $balancer = new LeastConnectionsBalancer();
        $balancer->select([]);
    }

    public function testSelectWithNoConnections(): void
    {
        $balancer = new LeastConnectionsBalancer();
        $nodes = [
            new Node('node1', 'value1'),
            new Node('node2', 'value2'),
        ];
        // With no connections, it should select one of them (randomly in case of tie)
        $selected = $balancer->select($nodes);
        $this->assertContains($selected, ['value1', 'value2']);
    }

    public function testSelectWithLeastConnections(): void
    {
        $balancer = new LeastConnectionsBalancer();
        $nodes = [
            $node1 = new Node('node1', 'value1'),
            $node2 = new Node('node2', 'value2'),
            $node3 = new Node('node3', 'value3'),
        ];

        $balancer->incrementConnection($node1);
        $balancer->incrementConnection($node1); // node1 has 2 connections
        $balancer->incrementConnection($node2); // node2 has 1 connection
        // node3 has 0 connections

        $this->assertEquals('value3', $balancer->select($nodes));

        $balancer->incrementConnection($node3); // node3 now has 1, same as node2

        $selected = $balancer->select($nodes);
        $this->assertContains($selected, ['value2', 'value3']);
    }

    public function testDecrementAndSelection(): void
    {
        $balancer = new LeastConnectionsBalancer();
        $nodes = [
            $node1 = new Node('node1', 'value1'),
            $node2 = new Node('node2', 'value2'),
        ];

        $balancer->incrementConnection($node1);
        $balancer->incrementConnection($node1);
        $balancer->incrementConnection($node2);

        // node1: 2, node2: 1. Should select node2
        $this->assertEquals('value2', $balancer->select($nodes));

        $balancer->decrementConnection($node1);

        // node1: 1, node2: 1. Should select either
        $this->assertContains($balancer->select($nodes), ['value1', 'value2']);

        $balancer->decrementConnection($node1);

        // node1: 0, node2: 1. Should select node1
        $this->assertEquals('value1', $balancer->select($nodes));
    }

    public function testIncrementConnection(): void
    {
        $balancer = new LeastConnectionsBalancer();
        $nodes = [
            $node1 = new Node('node1', 'value1'),
            $node2 = new Node('node2', 'value2'),
        ];

        // Initially both nodes should have 0 connections, so either can be selected
        $selected = $balancer->select($nodes);
        $this->assertContains($selected, ['value1', 'value2']);

        // Increment connection for node1
        $balancer->incrementConnection($node1);

        // node1: 1, node2: 0. Should select node2 (least connections)
        $this->assertEquals('value2', $balancer->select($nodes));

        // Increment connection for node2
        $balancer->incrementConnection($node2);

        // node1: 1, node2: 1. Should select either (tie)
        $selected = $balancer->select($nodes);
        $this->assertContains($selected, ['value1', 'value2']);

        // Increment connection for node1 again
        $balancer->incrementConnection($node1);

        // node1: 2, node2: 1. Should select node2 (least connections)
        $this->assertEquals('value2', $balancer->select($nodes));
    }

    public function testDecrementConnection(): void
    {
        $balancer = new LeastConnectionsBalancer();
        $nodes = [
            $node1 = new Node('node1', 'value1'),
            $node2 = new Node('node2', 'value2'),
        ];

        // Set up initial state with different connection counts
        $balancer->incrementConnection($node1);
        $balancer->incrementConnection($node1);
        $balancer->incrementConnection($node1); // node1: 3
        $balancer->incrementConnection($node2); // node2: 1

        // node1: 3, node2: 1. Should select node2
        $this->assertEquals('value2', $balancer->select($nodes));

        // Decrement connection for node1
        $balancer->decrementConnection($node1);

        // node1: 2, node2: 1. Should select node2
        $this->assertEquals('value2', $balancer->select($nodes));

        // Decrement connection for node1 again
        $balancer->decrementConnection($node1);

        // node1: 1, node2: 1. Should select either (tie)
        $selected = $balancer->select($nodes);
        $this->assertContains($selected, ['value1', 'value2']);

        // Decrement connection for node2
        $balancer->decrementConnection($node2);

        // node1: 1, node2: 0. Should select node2 (least connections)
        $this->assertEquals('value2', $balancer->select($nodes));
    }
}
