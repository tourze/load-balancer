<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests\Balancer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\LoadBalance\Balancer\WeightedBalancer;
use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\Node;

/**
 * @internal
 */
#[CoversClass(WeightedBalancer::class)]
class WeightedBalancerTest extends TestCase
{
    public function testSelectFromEmptyList(): void
    {
        $this->expectException(NoAvailableNodeException::class);
        $balancer = new WeightedBalancer();
        $balancer->select([]);
    }

    public function testSelectWithZeroWeights(): void
    {
        $balancer = new WeightedBalancer();
        $nodes = [
            new Node('node1', 'value1', 0),
            new Node('node2', 'value2', 0),
        ];
        $selected = $balancer->select($nodes);
        $this->assertContains($selected, ['value1', 'value2']);
    }

    public function testSelectWithOneNodeHavingAllWeight(): void
    {
        $balancer = new WeightedBalancer();
        $nodes = [
            new Node('node1', 'value1', 0),
            new Node('node2', 'value2', 100),
            new Node('node3', 'value3', 0),
        ];

        for ($i = 0; $i < 10; ++$i) {
            $this->assertEquals('value2', $balancer->select($nodes));
        }
    }

    public function testWeightedDistribution(): void
    {
        $balancer = new WeightedBalancer();
        $nodes = [
            new Node('node1', 'value1', 10), // 10%
            new Node('node2', 'value2', 90), // 90%
        ];

        $selections = ['value1' => 0, 'value2' => 0];
        $totalRuns = 1000;

        for ($i = 0; $i < $totalRuns; ++$i) {
            $selected = $balancer->select($nodes);
            if ('value1' === $selected) {
                ++$selections['value1'];
            } else {
                ++$selections['value2'];
            }
        }

        // Check if the distribution is roughly as expected.
        // 'value2' should be selected significantly more often than 'value1'.
        $this->assertGreaterThan($selections['value1'], $selections['value2']);

        // Check if the distribution is within a reasonable statistical margin.
        // 90% +/- 5% for 'value2'
        $this->assertGreaterThan($totalRuns * 0.85, $selections['value2']);
        $this->assertLessThan($totalRuns * 0.95, $selections['value2']);
    }
}
