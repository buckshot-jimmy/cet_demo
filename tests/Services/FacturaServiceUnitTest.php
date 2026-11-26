<?php

namespace App\Tests\Services;

use App\Entity\Factura;
use App\Repository\FacturaRepository;
use App\Services\FacturaService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class FacturaServiceUnitTest extends TestCase
{
    /**
     * @covers \App\Services\FacturaService::getAllFacturiByFilter
     */
    public function testGetsInvoicesByFilterFromRepository(): void
    {
        $filter = ['start' => 10, 'length' => 20];
        $invoices = ['facturi' => [['id' => 1]], 'total' => 1];
        $repository = $this->createMock(FacturaRepository::class);
        $repository->expects($this->once())
            ->method('getAllFacturi')
            ->with($filter)
            ->willReturn($invoices);

        $this->assertSame($invoices, $this->createService($repository)->getAllFacturiByFilter($filter));
    }

    /**
     * @covers \App\Services\FacturaService::getAllFacturiByFilter
     */
    public function testGetsInvoicesWithDefaultFilter(): void
    {
        $invoices = ['facturi' => [], 'total' => 0];
        $repository = $this->createMock(FacturaRepository::class);
        $repository->expects($this->once())
            ->method('getAllFacturi')
            ->with([])
            ->willReturn($invoices);

        $this->assertSame($invoices, $this->createService($repository)->getAllFacturiByFilter());
    }

    /**
     * @covers \App\Services\FacturaService::saveInvoice
     */
    public function testSavesInvoiceThroughRepository(): void
    {
        $invoice = new Factura();
        $repository = $this->createMock(FacturaRepository::class);
        $repository->expects($this->once())
            ->method('saveInvoice')
            ->with($invoice);

        $this->createService($repository)->saveInvoice($invoice);
    }

    /**
     * @covers \App\Services\FacturaService::getInvoiceById
     */
    public function testFindsInvoiceByIdThroughRepository(): void
    {
        $id = 17;
        $invoice = new Factura();
        $repository = $this->createMock(FacturaRepository::class);
        $repository->expects($this->once())
            ->method('find')
            ->with($id)
            ->willReturn($invoice);

        $this->assertSame($invoice, $this->createService($repository)->getInvoiceById($id));
    }

    /**
     * @covers \App\Services\FacturaService::reverseInvoice
     */
    public function testReversesInvoiceThroughRepository(): void
    {
        $invoice = new Factura();
        $repository = $this->createMock(FacturaRepository::class);
        $repository->expects($this->once())
            ->method('storneaza')
            ->with($invoice);

        $this->createService($repository)->reverseInvoice($invoice);
    }

    private function createService(FacturaRepository $repository): FacturaService
    {
        return new FacturaService($this->createMock(EntityManagerInterface::class), $repository);
    }
}