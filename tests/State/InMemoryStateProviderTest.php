<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests\State;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tourze\LoadBalance\State\InMemoryStateProvider;

/**
 * @internal
 */
#[CoversClass(InMemoryStateProvider::class)]
class InMemoryStateProviderTest extends TestCase
{
    public function testSetAndGetState(): void
    {
        $provider = $this->createProvider();
        $provider->setNodeState('b1', 'n1', 's1', 'test_value');
        $this->assertEquals('test_value', $provider->getNodeState('b1', 'n1', 's1'));
    }

    private function createProvider(): InMemoryStateProvider
    {
        return new InMemoryStateProvider();
    }

    public function testGetNonExistentState(): void
    {
        $provider = $this->createProvider();
        $this->assertNull($provider->getNodeState('b_non', 'n_non', 's_non'));
    }

    public function testSetAndGetIntegerState(): void
    {
        $provider = $this->createProvider();
        $provider->setNodeState('balancer1', 'node1', 'counter', 42);
        $this->assertEquals(42, $provider->getNodeState('balancer1', 'node1', 'counter'));
    }

    public function testSetAndGetArrayState(): void
    {
        $provider = $this->createProvider();
        $testArray = ['key1' => 'value1', 'key2' => 'value2'];
        $provider->setNodeState('balancer1', 'node1', 'config', $testArray);
        $this->assertEquals($testArray, $provider->getNodeState('balancer1', 'node1', 'config'));
    }

    public function testIncrementState(): void
    {
        $provider = $this->createProvider();
        $this->assertEquals(1, $provider->incrementNodeState('b2', 'n2', 's2'));
        $this->assertEquals(3, $provider->incrementNodeState('b2', 'n2', 's2', 2));
        $this->assertEquals(3, $provider->getNodeState('b2', 'n2', 's2'));
    }

    public function testIncrementNodeState(): void
    {
        $provider = $this->createProvider();
        // Test basic increment
        $this->assertEquals(1, $provider->incrementNodeState('b2', 'n2', 's2'));
        // Test increment with custom step
        $this->assertEquals(3, $provider->incrementNodeState('b2', 'n2', 's2', 2));
        // Verify final state
        $this->assertEquals(3, $provider->getNodeState('b2', 'n2', 's2'));
    }

    public function testIncrementStateFromExistingValue(): void
    {
        $provider = $this->createProvider();
        $provider->setNodeState('b_inc', 'n_inc', 's_inc', 10);
        $this->assertEquals(11, $provider->incrementNodeState('b_inc', 'n_inc', 's_inc'));
        $this->assertEquals(16, $provider->incrementNodeState('b_inc', 'n_inc', 's_inc', 5));
        $this->assertEquals(16, $provider->getNodeState('b_inc', 'n_inc', 's_inc'));
    }

    public function testIncrementStateWithNonIntegerValue(): void
    {
        $provider = $this->createProvider();
        $provider->setNodeState('b_str', 'n_str', 's_str', 'string_value');
        // Should convert to int (0) and then increment
        $this->assertEquals(1, $provider->incrementNodeState('b_str', 'n_str', 's_str'));
        $this->assertEquals(1, $provider->getNodeState('b_str', 'n_str', 's_str'));
    }

    public function testDecrementState(): void
    {
        $provider = $this->createProvider();
        $provider->setNodeState('b3', 'n3', 's3', 5);
        $this->assertEquals(4, $provider->decrementNodeState('b3', 'n3', 's3'));
        $this->assertEquals(2, $provider->decrementNodeState('b3', 'n3', 's3', 2));
        $this->assertEquals(2, $provider->getNodeState('b3', 'n3', 's3'));
    }

    public function testDecrementNodeState(): void
    {
        $provider = $this->createProvider();
        // Set initial state
        $provider->setNodeState('b3', 'n3', 's3', 5);
        // Test basic decrement
        $this->assertEquals(4, $provider->decrementNodeState('b3', 'n3', 's3'));
        // Test decrement with custom step
        $this->assertEquals(2, $provider->decrementNodeState('b3', 'n3', 's3', 2));
        // Verify final state
        $this->assertEquals(2, $provider->getNodeState('b3', 'n3', 's3'));
    }

    public function testDecrementStateToZero(): void
    {
        $provider = $this->createProvider();
        $provider->setNodeState('b4', 'n4', 's4', 1);
        $this->assertEquals(0, $provider->decrementNodeState('b4', 'n4', 's4'));
        // Should not go below zero
        $this->assertEquals(0, $provider->decrementNodeState('b4', 'n4', 's4'));
    }

    public function testDecrementStateFromZero(): void
    {
        $provider = $this->createProvider();
        // Decrementing from non-existent state (defaults to 0)
        $this->assertEquals(0, $provider->decrementNodeState('b_zero', 'n_zero', 's_zero'));
        $this->assertEquals(0, $provider->getNodeState('b_zero', 'n_zero', 's_zero'));
    }

    public function testDecrementStateBeyondZero(): void
    {
        $provider = $this->createProvider();
        $provider->setNodeState('b_beyond', 'n_beyond', 's_beyond', 3);
        // Trying to decrement by more than current value should stop at 0
        $this->assertEquals(0, $provider->decrementNodeState('b_beyond', 'n_beyond', 's_beyond', 5));
        $this->assertEquals(0, $provider->getNodeState('b_beyond', 'n_beyond', 's_beyond'));
    }

    public function testDecrementStateWithNonIntegerValue(): void
    {
        $provider = $this->createProvider();
        $provider->setNodeState('b_str_dec', 'n_str_dec', 's_str_dec', 'string_value');
        // Should convert to int (0) and not go below zero
        $this->assertEquals(0, $provider->decrementNodeState('b_str_dec', 'n_str_dec', 's_str_dec'));
        $this->assertEquals(0, $provider->getNodeState('b_str_dec', 'n_str_dec', 's_str_dec'));
    }

    public function testMultipleBallancersAndNodes(): void
    {
        $provider = $this->createProvider();

        // Set states for different balancers and nodes
        $provider->setNodeState('balancer1', 'node1', 'counter', 10);
        $provider->setNodeState('balancer1', 'node2', 'counter', 20);
        $provider->setNodeState('balancer2', 'node1', 'counter', 30);

        // Verify isolation between different balancers and nodes
        $this->assertEquals(10, $provider->getNodeState('balancer1', 'node1', 'counter'));
        $this->assertEquals(20, $provider->getNodeState('balancer1', 'node2', 'counter'));
        $this->assertEquals(30, $provider->getNodeState('balancer2', 'node1', 'counter'));
        $this->assertNull($provider->getNodeState('balancer2', 'node2', 'counter'));
    }

    public function testMultipleStateNames(): void
    {
        $provider = $this->createProvider();

        // Set multiple states for the same node
        $provider->setNodeState('b1', 'n1', 'counter', 42);
        $provider->setNodeState('b1', 'n1', 'status', 'active');
        $provider->setNodeState('b1', 'n1', 'config', ['timeout' => 30]);

        // Verify each state is independent
        $this->assertEquals(42, $provider->getNodeState('b1', 'n1', 'counter'));
        $this->assertEquals('active', $provider->getNodeState('b1', 'n1', 'status'));
        $this->assertEquals(['timeout' => 30], $provider->getNodeState('b1', 'n1', 'config'));
    }

    public function testStateIsolation(): void
    {
        $provider = $this->createProvider();

        // Operations on one state should not affect others
        $provider->setNodeState('test_balancer', 'test_node', 'counter1', 5);
        $provider->setNodeState('test_balancer', 'test_node', 'counter2', 10);

        $provider->incrementNodeState('test_balancer', 'test_node', 'counter1');
        $provider->decrementNodeState('test_balancer', 'test_node', 'counter2');

        $this->assertEquals(6, $provider->getNodeState('test_balancer', 'test_node', 'counter1'));
        $this->assertEquals(9, $provider->getNodeState('test_balancer', 'test_node', 'counter2'));
    }
}
