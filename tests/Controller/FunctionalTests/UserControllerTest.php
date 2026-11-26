<?php

namespace App\Tests\Controller\FunctionalTests;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class UserControllerTest extends WebTestCase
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

        $this->userAdmin = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('ciprianmarta.cm@gmail.com');
    }

    /**
     * @covers \App\Controller\UserController::utilizatori
     */
    public function testRenderUsersWithDeniedAccess()
    {
        $this->client->catchExceptions(false);

        $this->expectException(AccessDeniedException::class);

        $this->client->loginUser($this->testUser, 'main');

        $this->client->request('GET', '/user');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @covers \App\Controller\UserController::utilizatori
     */
    public function testRenderUsers()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/user');

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Utilizatori', $response->getContent());
    }

    /**
     * @covers \App\Controller\UserController::list
     */
    public function testListUsersWithDeniedAccess()
    {
        $this->client->catchExceptions(false);

        $this->expectException(AccessDeniedException::class);

        $this->client->loginUser($this->testUser, 'main');

        $this->client->request('GET', '/user/list');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @covers \App\Controller\UserController::list
     */
    public function testListUsers()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/user/list', ['loggedUserId' => 1, 'sort' => null]);
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsTotal', $response->getContent());
        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }


    /**
     * @covers \App\Controller\UserController::getUtilizator
     */
    public function testCanGetUser()
    {
        $userId = $this->testUser->getId();

        $repoResult = [
            'id' => $userId,
            'username' => 'test',
            'titulatura' => '',
        ];

        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/user/get_user', ['id' => $userId]);

        $response = $this->client->getResponse();

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);

        $this->assertStringContainsString('titulatura', $response->getContent());
        $this->assertStringContainsString('username', $response->getContent());

        $this->assertSame(Response::HTTP_OK, $data['status']);
//        $this->assertSame('Successful operation', $data['message']);
    }
}
