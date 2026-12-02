<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

class ResponseHelper
{
    public function __construct(private TranslatorInterface $translator) {}

    public function success(array $data = [], $msg = null): JsonResponse
    {
        return new JsonResponse(array_merge([
            'status' => Response::HTTP_OK,
            'message' => $msg ? $this->translator->trans($msg) : $this->translator->trans('Successful operation'),
        ], $data), Response::HTTP_OK);
    }

    public function fail(string $messages = ''): JsonResponse
    {
        return new JsonResponse([
            'status' => Response::HTTP_BAD_REQUEST,
            'message' => $this->translator->trans('Failed operation') . ' ' . $messages,
        ], Response::HTTP_BAD_REQUEST);
    }
}
