<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\ErrorController;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Contracts\Translation\TranslatorInterface;

class ErrorControllerUnitTest extends TestCase
{
    private TranslatorInterface $translator;
    private ErrorController $controller;

    protected function setUp(): void
    {
        $this->translator = $this->createMock(TranslatorInterface::class);
        $this->controller = new ErrorController($this->translator);
    }

    /**
     * @covers \App\Controller\ErrorController::__construct
     */
    public function testCanBuildController(): void
    {
        $this->assertInstanceOf(ErrorController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\ErrorController::show
     */
    public function testItHandleHandlerFailedExceptionWithReset(): void
    {
        $message = 'Test error';

        $this->translator->method('trans')
            ->willReturnCallback(static fn (string $translatedMessage): string => $translatedMessage);

        $request = new Request();
        $exception = new HandlerFailedException(
            new Envelope($this->controller),
            [new \Exception($message, 4001), new \Exception('test2', 5001)]
        );

        $request->attributes->set('exception', $exception);
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        $response = $this->controller->show($request);
        $data = json_decode($response->getContent(), true);

        $this->assertSame('Test error', $data['message']);
    }

    /**
     * @dataProvider dataProviderException
     */
    public function testAjaxRequestReturnsJsonResponse(string $message, int $code, int $responseCode): void
    {
        $this->translator->method('trans')
            ->willReturnCallback(static fn (string $translatedMessage): string => $translatedMessage);

        $exception = new \Exception(message: $message, code: $code);

        $request = new Request();
        $request->attributes->set('exception', $exception);
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        $response = $this->controller->show($request);
        $data = json_decode($response->getContent(), true);

        $this->assertSame($responseCode, $data['status_code']);
        $this->assertSame($message, $data['message']);
    }

    public function dataProviderException(): iterable
    {
        yield ['Test error', 4041, Response::HTTP_NOT_FOUND];
        yield ['An error occured', 9009, Response::HTTP_BAD_REQUEST];
        yield ['Internal Server Error', 5001, Response::HTTP_INTERNAL_SERVER_ERROR];
        yield ['Bad Request', 4001, Response::HTTP_BAD_REQUEST];
        yield ['Created', 2001, Response::HTTP_CREATED];
        yield ['Conflict', 4009, Response::HTTP_CONFLICT];
    }
}