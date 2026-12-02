<?php

namespace App\Services;

use App\Entity\MedicTrimitator;
use App\Entity\Owner;
use App\Entity\Role;
use App\Entity\Serviciu;
use App\Entity\Specialitate;
use App\Entity\Titulatura;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class EntityHelper
{
    public function __construct(private EntityManagerInterface $em) {}

    public function getAllServices(): array
    {
        return $this->em->getRepository(Serviciu::class)->getAllServicii();
    }

    public function getAllDoctors(): array
    {
        return $this->em->getRepository(User::class)->getAllMedici();
    }

    public function getAllOwners(): array
    {
        return $this->em->getRepository(Owner::class)->getAllOwners();
    }

    public function getAllSendingDoctors(): array
    {
        return $this->em->getRepository(MedicTrimitator::class)->findAll();
    }

    public function getAllRoles(): array
    {
        return $this->em->getRepository(Role::class)->getAllRoles();
    }

    public function getAllSpecialitati(): array
    {
        return $this->em->getRepository(Specialitate::class)->findAll();
    }

    public function getAllTitulaturi(): array
    {
        return $this->em->getRepository(Titulatura::class)->findAll();
    }
}
