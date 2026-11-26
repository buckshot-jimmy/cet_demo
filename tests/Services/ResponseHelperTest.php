<?php

namespace App\Tests\Services;

use App\Services\ResponseHelper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

class ResponseHelperTest extends TestCase
{
    /**
     * @covers \App\Services\ResponseHelper::__construct
     * @covers \App\Services\ResponseHelper::success
     */
    public function testReturnsSuccessResponseWithTranslatedMessageAndData(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->expects($this->once())
            ->method('trans')
            ->with('Invoice saved')
            ->willReturn('Translated invoice saved');

        $response = (new ResponseHelper($translator))->success(['id' => 42], 'Invoice saved');

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame([
            'status' => Response::HTTP_OK,
            'message' => 'Translated invoice saved',
            'id' => 42,
        ], json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * @covers \App\Services\ResponseHelper::success
     */
    public function testUsesTranslatedDefaultMessageWhenNoMessageIsProvided(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->expects($this->once())
            ->method('trans')
            ->with('Successful operation')
            ->willReturn('Translated success');

        $response = (new ResponseHelper($translator))->success();

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame([
            'status' => Response::HTTP_OK,
            'message' => 'Translated success',
        ], json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * @covers \App\Services\ResponseHelper::fail
     */
    public function testReturnsBadRequestWithTranslatedFailurePrefix(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->expects($this->once())
            ->method('trans')
            ->with('Failed operation')
            ->willReturn('Translated failure');

        $response = (new ResponseHelper($translator))->fail('Invalid invoice');

        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame([
            'status' => Response::HTTP_BAD_REQUEST,
            'message' => 'Translated failure Invalid invoice',
        ], json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR));
    }
}