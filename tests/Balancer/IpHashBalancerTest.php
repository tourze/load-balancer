<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests\Balancer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\LoadBalance\Balancer\IpHashBalancer;
use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\Node;

/**
 * @internal
 */
#[CoversClass(IpHashBalancer::class)]
class IpHashBalancerTest extends TestCase
{
    public function testSelectFromEmptyList(): void
    {
        $this->expectException(NoAvailableNodeException::class);
        $balancer = new IpHashBalancer('127.0.0.1');
        $balancer->select([]);
    }

    public function testConsistency(): void
    {
        $nodes = [
            new Node('node1', 'value1'),
            new Node('node2', 'value2'),
            new Node('node3', 'value3'),
        ];
        $ip = '192.168.1.100';

        $balancer = new IpHashBalancer($ip);
        $firstSelection = $balancer->select($nodes);

        // For the same IP, the selection should always be the same
        for ($i = 0; $i < 10; ++$i) {
            $this->assertEquals($firstSelection, $balancer->select($nodes));
        }
    }

    public function testDistribution(): void
    {
        $nodes = [
            new Node('node1', 'value1'),
            new Node('node2', 'value2'),
            new Node('node3', 'value3'),
            new Node('node4', 'value4'),
            new Node('node5', 'value5'),
        ];

        $selections = [];
        // Generate a bunch of IPs in a subnet
        for ($i = 1; $i <= 100; ++$i) {
            $ip = '192.168.1.' . $i;
            $balancer = new IpHashBalancer($ip);
            $selected = $balancer->select($nodes);
            $key = array_search($selected, ['value1', 'value2', 'value3', 'value4', 'value5'], true);
            if (!isset($selections[$key])) {
                $selections[$key] = 0;
            }
            ++$selections[$key];
        }

        // Check that more than one node was selected, indicating some distribution
        $this->assertGreaterThan(1, count($selections));
        // Check that all nodes were selected at least once (statistically likely for this input)
        $this->assertCount(count($nodes), $selections, 'Expected all nodes to be hit at least once over 100 different IPs.');
    }
}
