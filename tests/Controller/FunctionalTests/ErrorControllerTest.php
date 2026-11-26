<?php

namespace App\Tests\Controller\FunctionalTests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ErrorControllerTest extends WebTestCase
{
    public function testWithNonAjaxRequest()
    {
        $client = static::createClient();

        $client->request('GET', '/non_existing_route');

        $response = $client->getResponse();

        $this->assertResponseStatusCodeSame(404);
        $this->assertStringContainsString('A aparut o eroare.', $response);
    }
}
