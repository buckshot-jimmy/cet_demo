<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

class ResponseHelper
{
    public function __construct(private TranslatorInterface $translator) {}

    public function success(array $data = []): JsonResponse
    {
        return new JsonResponse(array_merge([
            'status' => Response::HTTP_OK,
            'message' => $this->translator->trans('Successful operation'),
        ], $data), Response::HTTP_OK);
    }
}