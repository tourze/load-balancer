<?php

declare(strict_types=1);

namespace Tourze\LoadBalance\Tests\Exception;

use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\LoadBalance\Exception\NoAvailableNodeException;
use Tourze\PHPUnitBase\AbstractExceptionTestCase;

/**
 * @internal
 */
#[CoversClass(NoAvailableNodeException::class)]
class NoAvailableNodeExceptionTest extends AbstractExceptionTestCase
{
    public function testExceptionIsInstanceOfException(): void
    {
        $exception = new NoAvailableNodeException();

        $this->assertInstanceOf(\Exception::class, $exception);
    }

    public function testExceptionWithMessage(): void
    {
        $message = 'No available nodes found';
        $exception = new NoAvailableNodeException($message);

        $this->assertEquals($message, $exception->getMessage());
    }

    public function testExceptionWithMessageAndCode(): void
    {
        $message = 'No available nodes found';
        $code = 404;
        $exception = new NoAvailableNodeException($message, $code);

        $this->assertEquals($message, $exception->getMessage());
        $this->assertEquals($code, $exception->getCode());
    }

    public function testExceptionWithPreviousException(): void
    {
        $previous = new \RuntimeException('Previous error');
        $message = 'No available nodes found';
        $exception = new NoAvailableNodeException($message, 0, $previous);

        $this->assertEquals($message, $exception->getMessage());
        $this->assertSame($previous, $exception->getPrevious());
    }
}
