<?php

namespace App\Tests\EventListener;

use App\EventListener\DatabaseConnectionResetListener;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class DatabaseConnectionResetListenerTest extends TestCase
{
    public function setUp(): void
    {
        $this->conn = $this->createMock(Connection::class);
        $this->listener = new DatabaseConnectionResetListener($this->conn);
    }

    /**
     * @covers \App\EventListener\DatabaseConnectionResetListener::__construct
     */
    public function testItCanBuildListener()
    {
        $this->assertInstanceOf(DatabaseConnectionResetListener::class, $this->listener);
    }

    /**
     * @covers \App\EventListener\DatabaseConnectionResetListener::__invoke
     */
    public function testItCanCloseConnection()
    {
        $kernel = $this->createMock(HttpKernelInterface::class);
        $request = $this->createMock(Request::class);
        $response = $this->createMock(Response::class);

        $this->conn->method('isConnected')->willReturn(true);
        $this->conn->expects($this->once())->method('close');

        $this->listener->__invoke(new TerminateEvent($kernel, $request, $response));
    }
}
