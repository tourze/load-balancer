<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests\Balancer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\LoadBalance\Balancer\RandomBalancer;
use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\LoadBalance\Node;

/**
 * @internal
 */
#[CoversClass(RandomBalancer::class)]
class RandomBalancerTest extends TestCase
{
    public function testSelectFromEmptyList(): void
    {
        $this->expectException(NoAvailableNodeException::class);
        $balancer = new RandomBalancer();
        $balancer->select([]);
    }

    public function testSelectFromSingleNode(): void
    {
        $balancer = new RandomBalancer();
        $node = new Node('node1', 'value1');
        $selected = $balancer->select([$node]);
        $this->assertEquals('value1', $selected);
    }

    public function testSelectFromMultipleNodes(): void
    {
        $balancer = new RandomBalancer();
        $nodes = [
            new Node('node1', 'value1'),
            new Node('node2', 'value2'),
            new Node('node3', 'value3'),
        ];
        $possibleValues = ['value1', 'value2', 'value3'];

        $selected = $balancer->select($nodes);
        $this->assertContains($selected, $possibleValues);

        // 为了验证随机性，多次运行并检查结果是否唯一
        // 在测试环境中，如果节点数较少，随机结果可能碰巧相同，因此断言至少出现一种以上即可
        $selections = [];
        for ($i = 0; $i < 20; ++$i) {
            $selections[] = $balancer->select($nodes);
        }
        $uniqueSelections = array_unique($selections);
        $this->assertGreaterThan(1, count($uniqueSelections), 'Over 20 runs, we expect more than 1 unique node to be selected.');
    }
}
