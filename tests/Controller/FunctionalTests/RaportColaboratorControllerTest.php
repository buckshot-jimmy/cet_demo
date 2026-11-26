<?php

namespace App\Tests\Controller\FunctionalTests;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class RaportColaboratorControllerTest extends WebTestCase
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
     * @covers \App\Controller\RaportColaboratorController::rapoarte
     */
    public function testViewRapoarteWithAccessDenied()
    {
        $this->client->loginUser($this->testUser, 'main');

        $this->client->catchExceptions(false);

        $this->expectException(AccessDeniedException::class);

        $this->client->request('GET', '/rapoarte');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::rapoarte
     */
    public function testViewRapoarteColaboratoriRender()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/rapoarte');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Rapoarte plati medici colaboratori', $response->getContent());
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::listRapoarteColaboratori
     */
    public function testViewRapoarteColaboratoriListRenderWithAccessDenied()
    {
        $this->client->loginUser($this->testUser, 'main');

        $this->client->catchExceptions(false);

        $this->expectException(AccessDeniedException::class);

        $this->client->request('GET', '/list_rapoarte_colaboratori');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::listRapoarteColaboratori
     */
    public function testViewRapoarteColaboratoriListRender()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/list_rapoarte_colaboratori');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsTotal', $response->getContent());
        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }


    /**
     * @covers \App\Controller\RaportColaboratorController::getColaboratoriOwner
     */
    public function testCanGetColaboratoriOwner()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/rapoarte/get_colaboratori_owner', ['ownerId' => 11222]);

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('data', $response->getContent());
    }
}
