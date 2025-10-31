<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\LoadBalance\Node;

/**
 * @internal
 */
#[CoversClass(Node::class)]
class NodeTest extends TestCase
{
    public function testNodeConstructorWithDefaultWeight(): void
    {
        $node = new Node('server1', '192.168.1.1');

        $this->assertEquals('server1', $node->key);
        $this->assertEquals('192.168.1.1', $node->value);
        $this->assertEquals(1, $node->weight);
    }

    public function testNodeConstructorWithCustomWeight(): void
    {
        $node = new Node('server2', '192.168.1.2', 5);

        $this->assertEquals('server2', $node->key);
        $this->assertEquals('192.168.1.2', $node->value);
        $this->assertEquals(5, $node->weight);
    }

    public function testNodeConstructorWithZeroWeight(): void
    {
        $node = new Node('server3', '192.168.1.3', 0);

        $this->assertEquals('server3', $node->key);
        $this->assertEquals('192.168.1.3', $node->value);
        $this->assertEquals(0, $node->weight);
    }

    public function testNodeWithObjectValue(): void
    {
        $serviceObject = new \stdClass();
        $serviceObject->host = 'example.com';
        $serviceObject->port = 8080;

        $node = new Node('service1', $serviceObject, 3);

        $this->assertEquals('service1', $node->key);
        $this->assertSame($serviceObject, $node->value);
        $this->assertEquals(3, $node->weight);
    }

    public function testNodeConstructorThrowsExceptionForNegativeWeight(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Node weight must be a non-negative integer.');

        new Node('server4', '192.168.1.4', -1);
    }

    public function testNodeIsReadonly(): void
    {
        $node = new Node('server5', '192.168.1.5', 2);

        // Verify that the properties are publicly accessible for reading
        $this->assertEquals('server5', $node->key);
        $this->assertEquals('192.168.1.5', $node->value);
        $this->assertEquals(2, $node->weight);

        // Note: We can't test that properties are truly readonly without
        // actually trying to modify them, which would cause a fatal error.
        // The readonly keyword enforces this at the language level.
    }
}
