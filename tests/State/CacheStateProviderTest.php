<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests\State;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Tourze\LoadBalance\State\CacheStateProvider;

/**
 * @internal
 */
#[CoversClass(CacheStateProvider::class)]
class CacheStateProviderTest extends TestCase
{
    private CacheItemPoolInterface $cache;

    public function testSetAndGetState(): void
    {
        $provider = $this->createProvider();
        $provider->setNodeState('b1', 'n1', 's1', 'test_value');
        $this->assertEquals('test_value', $provider->getNodeState('b1', 'n1', 's1'));
    }

    private function createProvider(): CacheStateProvider
    {
        return new CacheStateProvider($this->cache, 'test_tourze_lb_');
    }

    public function testGetNonExistentState(): void
    {
        $provider = $this->createProvider();
        $this->assertNull($provider->getNodeState('b_non', 'n_non', 's_non'));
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

    protected function setUp(): void
    {
        parent::setUp();
        $this->cache = new ArrayAdapter();
    }
}
