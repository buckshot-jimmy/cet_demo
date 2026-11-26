<?php

namespace App\Tests\Controller\FunctionalTests;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class ServiciuPretControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->testUser = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('test@test.ro');

        $this->testMedic = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('damian.popescu@mindreset.ro');

    }

    /**
     * @covers \App\Controller\ServiciuPretController::preturi
     */
    public function testCanGetOwners()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/servicii_preturi');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Servicii si tarife', $response->getContent());
    }

    /**
     * @covers \App\Controller\ServiciuPretController::list
     */
    public function testItCanReturnListPreturi(): void
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/servicii_preturi/list');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsTotal', $response->getContent());
        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }


    /**
     * @covers \App\Controller\ServiciuPretController::getPret
     */
    public function testItCanGetPret()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/servicii_preturi/get_pret', ['id' => 1]);

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('pretData', $response->getContent());
    }

    /**
     * @covers \App\Controller\ServiciuPretController::getPreturiForMedic
     */
    public function testItCanGetPreturiMedic()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/servicii_preturi/get_preturi_medic',
            ['medic' => $this->testMedic->getId()]);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        $this->assertIsArray($data['preturiMedic']);
    }
}
