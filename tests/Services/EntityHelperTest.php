<?php

namespace App\Tests\Services;

use App\Entity\MedicTrimitator;
use App\Entity\Owner;
use App\Entity\Serviciu;
use App\Entity\User;
use App\Repository\MedicTrimitatorRepository;
use App\Repository\OwnerRepository;
use App\Repository\ServiciuRepository;
use App\Repository\UserRepository;
use App\Services\EntityHelper;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class EntityHelperTest extends TestCase
{
    /**
     * @covers \App\Services\EntityHelper::__construct
     * @covers \App\Services\EntityHelper::getAllServices
     */
    public function testGetsAllServicesFromServiceRepository(): void
    {
        $services = [['id' => 1], ['id' => 2]];
        $repository = $this->createMock(ServiciuRepository::class);
        $repository->expects($this->once())
            ->method('getAllServicii')
            ->willReturn($services);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('getRepository')
            ->with(Serviciu::class)
            ->willReturn($repository);

        $this->assertSame($services, (new EntityHelper($entityManager))->getAllServices());
    }

    /**
     * @covers \App\Services\EntityHelper::getAllDoctors
     */
    public function testGetsAllDoctorsFromUserRepository(): void
    {
        $doctors = [['id' => 1], ['id' => 2]];
        $repository = $this->createMock(UserRepository::class);
        $repository->expects($this->once())
            ->method('getAllMedici')
            ->willReturn($doctors);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('getRepository')
            ->with(User::class)
            ->willReturn($repository);

        $this->assertSame($doctors, (new EntityHelper($entityManager))->getAllDoctors());
    }

    /**
     * @covers \App\Services\EntityHelper::getAllOwners
     */
    public function testGetsAllOwnersFromOwnerRepository(): void
    {
        $owners = [['id' => 1], ['id' => 2]];
        $repository = $this->createMock(OwnerRepository::class);
        $repository->expects($this->once())
            ->method('getAllOwners')
            ->willReturn($owners);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('getRepository')
            ->with(Owner::class)
            ->willReturn($repository);

        $this->assertSame($owners, (new EntityHelper($entityManager))->getAllOwners());
    }

    /**
     * @covers \App\Services\EntityHelper::getAllSendingDoctors
     */
    public function testGetsAllSendingDoctorsFromMedicTrimitatorRepository(): void
    {
        $sendingDoctors = [['id' => 1], ['id' => 2]];
        $repository = $this->createMock(MedicTrimitatorRepository::class);
        $repository->expects($this->once())
            ->method('findAll')
            ->willReturn($sendingDoctors);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('getRepository')
            ->with(MedicTrimitator::class)
            ->willReturn($repository);

        $this->assertSame($sendingDoctors, (new EntityHelper($entityManager))->getAllSendingDoctors());
    }
}